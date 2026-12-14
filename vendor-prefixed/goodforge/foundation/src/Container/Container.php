<?php
/**
 * Service container.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container;

use Closure;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages contain class names only and are never rendered as HTML.

/**
 * Small autowiring container modeled on WooCommerce's RuntimeContainer (ADR 0002).
 *
 * - Constructor arguments with a class or interface type are resolved recursively.
 * - Every resolved instance is shared for the rest of the request.
 * - Only classes in the plugin's namespace or in the foundation's own (scoped) namespace resolve.
 * - Values that can't be autowired are bound with set().
 */
final class Container {

	/**
	 * Resolved, shared instances by id.
	 *
	 * @var array<string, object>
	 */
	private array $resolved = [];

	/**
	 * Factories by id.
	 *
	 * @var array<string, Closure(Container): object>
	 */
	private array $factories = [];

	/**
	 * Namespace prefixes that may be autowired, each ending with a backslash.
	 *
	 * @var list<string>
	 */
	private array $allowed_namespaces;

	/**
	 * Creates the container.
	 *
	 * @param list<string> $allowed_namespaces Root namespaces that may be autowired, in addition to the foundation's own.
	 */
	public function __construct( array $allowed_namespaces ) {
		$foundation_namespace = substr( __NAMESPACE__, 0, -strlen( '\\Container' ) );

		$this->allowed_namespaces = array_values(
			array_unique(
				array_map(
					static fn ( string $root ): string => rtrim( $root, '\\' ) . '\\',
					[ ...$allowed_namespaces, $foundation_namespace ]
				)
			)
		);
	}

	/**
	 * Binds an id to a ready instance, or to a factory closure that receives the container.
	 *
	 * @param string $id         Class or interface name.
	 * @param object $definition Instance, or `Closure(Container): object`.
	 * @return void
	 */
	public function set( string $id, object $definition ): void {
		unset( $this->resolved[ $id ], $this->factories[ $id ] );

		if ( $definition instanceof Closure ) {
			$this->factories[ $id ] = $definition;
			return;
		}

		$this->resolved[ $id ] = $definition;
	}

	/**
	 * Returns the shared instance for an id, building it on first use.
	 *
	 * @template T of object
	 * @param class-string<T> $id Class or interface name.
	 * @return T
	 *
	 * @throws ContainerException When the id can't be resolved.
	 */
	public function get( string $id ): object {
		$instance = $this->resolve( $id, [] );

		if ( ! $instance instanceof $id ) {
			throw new ContainerException( sprintf( 'The binding for "%s" returned an instance of "%s".', $id, get_class( $instance ) ) );
		}

		return $instance;
	}

	/**
	 * Whether the container can return an instance for an id.
	 *
	 * @param string $id Class or interface name.
	 * @return bool
	 */
	public function has( string $id ): bool {
		if ( isset( $this->resolved[ $id ] ) || isset( $this->factories[ $id ] ) ) {
			return true;
		}

		return $this->is_allowed( $id ) && class_exists( $id ) && ( new ReflectionClass( $id ) )->isInstantiable();
	}

	/**
	 * Resolves an id while tracking the resolution chain.
	 *
	 * @param string       $id    Class or interface name.
	 * @param list<string> $chain Ids currently being resolved.
	 * @return object
	 *
	 * @throws ContainerException When the id can't be resolved.
	 */
	private function resolve( string $id, array $chain ): object {
		if ( isset( $this->resolved[ $id ] ) ) {
			return $this->resolved[ $id ];
		}

		if ( in_array( $id, $chain, true ) ) {
			throw new ContainerException( sprintf( 'Recursive resolution of "%s": %s.', $id, implode( ' -> ', [ ...$chain, $id ] ) ) );
		}

		$chain[] = $id;

		$instance = isset( $this->factories[ $id ] )
			? ( $this->factories[ $id ] )( $this )
			: $this->build( $id, $chain );

		$this->resolved[ $id ] = $instance;

		return $instance;
	}

	/**
	 * Builds a class by autowiring its constructor.
	 *
	 * @param string       $id    Class name.
	 * @param list<string> $chain Ids currently being resolved.
	 * @return object
	 *
	 * @throws ContainerException When the class is outside the allowed namespaces or can't be built.
	 */
	private function build( string $id, array $chain ): object {
		if ( ! $this->is_allowed( $id ) ) {
			throw new ContainerException( sprintf( '"%s" is outside the namespaces this container may autowire. Bind it with set().', $id ) );
		}

		if ( ! class_exists( $id ) ) {
			$reason = interface_exists( $id ) ? 'is an interface with no binding' : 'does not exist';
			throw new ContainerException( sprintf( '"%s" %s.', $id, $reason ) );
		}

		try {
			$reflection = new ReflectionClass( $id );

			if ( ! $reflection->isInstantiable() ) {
				throw new ContainerException( sprintf( '"%s" is not instantiable.', $id ) );
			}

			$constructor = $reflection->getConstructor();
			if ( null === $constructor ) {
				return $reflection->newInstance();
			}

			$arguments = [];
			foreach ( $constructor->getParameters() as $parameter ) {
				$type = $parameter->getType();

				if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
					// An optional dependency with no binding (for example `?LogSink $sink = null`) keeps its default.
					if ( $parameter->isDefaultValueAvailable() && ! $this->has( $type->getName() ) ) {
						$arguments[] = $parameter->getDefaultValue();
						continue;
					}

					$arguments[] = $this->resolve( $type->getName(), $chain );
					continue;
				}

				if ( $parameter->isDefaultValueAvailable() ) {
					$arguments[] = $parameter->getDefaultValue();
					continue;
				}

				throw new ContainerException( sprintf( 'Cannot autowire argument "$%s" of "%s": it has no class type and no default. Bind the class with set().', $parameter->getName(), $id ) );
			}

			return $reflection->newInstanceArgs( $arguments );
		} catch ( ReflectionException $exception ) {
			throw new ContainerException( sprintf( 'Reflection failed for "%s": %s', $id, $exception->getMessage() ), 0, $exception );
		}
	}

	/**
	 * Whether an id lives in an allowed namespace.
	 *
	 * @param string $id Class or interface name.
	 * @return bool
	 */
	private function is_allowed( string $id ): bool {
		$id = ltrim( $id, '\\' );

		foreach ( $this->allowed_namespaces as $namespace ) {
			if ( str_starts_with( $id, $namespace ) ) {
				return true;
			}
		}

		return false;
	}
}
