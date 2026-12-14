/**
 * Public exports of the GoodForge admin shell (ADR 0008).
 *
 * Plugins import from `@goodforge/foundation`, which their webpack config aliases
 * to this folder, so each plugin bundles its own copy.
 */
export { default as AdminShell } from './AdminShell';
export { default as NoticesArea } from './NoticesArea';
export { default as SaveBar } from './SaveBar';
export { default as ProTab } from './ProTab';
export { default as useOptionStore } from './useOptionStore';
export { default as readConfig } from './readConfig';
