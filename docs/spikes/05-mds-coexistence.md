# Spike 5 — MDS SDK next to other MeuMouse plugins

**Question:** do we need Strauss (namespace prefixing) to ship the MDS SDK next to other plugins that
bundle it?

## Result

No. The SDK loader (`mds-sdk.php`) is version-aware: each copy only registers itself in
`$GLOBALS['mds_sdk_registry']`, and on `plugins_loaded` (priority -100) the newest copy boots. On the
dev site, four plugins (Headpress, HubGo, Account Genius, Inter Empresas) carried SDK 1.3.0 when the spike ran. All four
register, exactly one copy is autoloaded and no class is declared twice.

## Conditions

- Account Genius never references SDK classes before `mds_sdk_loaded`. `Core\License` (phase 1)
  registers inside that action, as Headpress does.
- Composer resolves `meumouse/mds-php-sdk` (now `^1.4`) from Packagist; `build.mjs` drops the SDK's dev files
  (`AGENTS.md`, `CLAUDE.md`, `bin/`) from the package.

## Change to the plan

Section 9 of the roadmap recommended Strauss. Drop it: the SDK loader already solves the problem.
