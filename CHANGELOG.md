# Changelog

## [0.17.0](https://github.com/getmilpa/tool-runtime/compare/v0.19.5...v0.17.0) (2026-12-18)


### ⚠ BREAKING CHANGES

* consent on the cli channel is a signature that names the call
* tool lifecycle events — tool.executing (interceptable) / executed / failed
* resolve verifications by request id (core 0.4 seam)
* split verification into request/resolve tools, stdio context, self-explaining denials
* direct human_verify (no double gate) + typed tool listings

### Features

* a permission the session already recorded is consent too ([#16](https://github.com/getmilpa/tool-runtime/issues/16)) ([05770e0](https://github.com/getmilpa/tool-runtime/commit/05770e025cb0f15822d4d82732f3b969617785a3))
* attribute local actions to the operator the OS reports ([8b553b1](https://github.com/getmilpa/tool-runtime/commit/8b553b117cee775d590c6256f0396f0eb1379c47))
* carry result budgets through governed tool calls ([16b28dd](https://github.com/getmilpa/tool-runtime/commit/16b28dd0aed63fafbf19f2697f5102a8b1189128))
* carry result budgets through governed tool calls ([9166860](https://github.com/getmilpa/tool-runtime/commit/91668609d208b5d98eda21737d44b8c3cb511a92))
* consent on the cli channel is a signature that names the call ([68d9601](https://github.com/getmilpa/tool-runtime/commit/68d9601cbc3a43568f9995f2f5d8fbb0564970c7))
* direct human_verify (no double gate) + typed tool listings ([6442fb3](https://github.com/getmilpa/tool-runtime/commit/6442fb3ed92e8a76b085571a2d375585f10b1ac8))
* **identity:** name why a signature established nobody ([#48](https://github.com/getmilpa/tool-runtime/issues/48)) ([b93612c](https://github.com/getmilpa/tool-runtime/commit/b93612c25f61b4e16a45d533e32f32b00f44bb42))
* Inspection, y PolicyGate/ToolRegistry al día con la fuente ([c24d75e](https://github.com/getmilpa/tool-runtime/commit/c24d75e0d1260731e101fcbcddbf1593ee6818e0))
* milpa/tool-runtime initial public release ([730f08f](https://github.com/getmilpa/tool-runtime/commit/730f08f1669a07890570dd3f849f6c807dbd42eb))
* object-shaped tool parameters via #[Param(type: object)] ([4f75d6b](https://github.com/getmilpa/tool-runtime/commit/4f75d6b62b6aa7fb179f8bb14d84ea8caabdc312))
* **policy:** judge concrete calls before consent ([3a24399](https://github.com/getmilpa/tool-runtime/commit/3a24399465a4ebfdbadffa566a80fe8867e57d92))
* resolve verifications by request id (core 0.4 seam) ([368fe8f](https://github.com/getmilpa/tool-runtime/commit/368fe8fa7b81e8e694503ca0387f51e9aa69db69))
* split verification into request/resolve tools, stdio context, self-explaining denials ([2107455](https://github.com/getmilpa/tool-runtime/commit/21074552674cceae190bb718a6a351f7572465b6))
* the events declare themselves — every tool.* and verification.* name is declared to the dispatcher ([#38](https://github.com/getmilpa/tool-runtime/issues/38)) ([39edbf0](https://github.com/getmilpa/tool-runtime/commit/39edbf0cbf63811d3d724b2cd7231324a6e8b468))
* the gate decides on the fact, and never learns to spell ([#19](https://github.com/getmilpa/tool-runtime/issues/19)) ([ff3bc1b](https://github.com/getmilpa/tool-runtime/commit/ff3bc1bafc1bf16c5b63c027134bf3803c8ca44f))
* the gate lives here — ToolCallGate, ToolCallRecorder, ToolCallRefused and GatedToolCalls ([#33](https://github.com/getmilpa/tool-runtime/issues/33)) ([3837671](https://github.com/getmilpa/tool-runtime/commit/38376716fcaa809c03c0ff046a28c54cd922dbfe))
* the granted verdict travels to the run instead of dying at the banner ([#29](https://github.com/getmilpa/tool-runtime/issues/29)) ([eba03a7](https://github.com/getmilpa/tool-runtime/commit/eba03a708b888d92b6598f1f04d537eb664fde92))
* the manifest names the holder, so a process that never builds an emitter still knows its events ([#40](https://github.com/getmilpa/tool-runtime/issues/40)) ([beba641](https://github.com/getmilpa/tool-runtime/commit/beba641120d0143bd5c2bd0bcfeaec2901b898ee))
* the protocol can say whether a payload ASKED or DID ([#26](https://github.com/getmilpa/tool-runtime/issues/26)) ([5a5e772](https://github.com/getmilpa/tool-runtime/commit/5a5e772a8f1f1c147ca2dc23b07005f7dfafe3c3))
* the TUI gets its own channel ([91304d1](https://github.com/getmilpa/tool-runtime/commit/91304d165ea6106fd7abdb2a3dd2308da8c63e80))
* tool lifecycle events — tool.executing (interceptable) / executed / failed ([f6c2878](https://github.com/getmilpa/tool-runtime/commit/f6c2878f5b4badc794ee4deaf4df03789564316c))
* ToolContext::web + unknown channel fails closed ([62f0877](https://github.com/getmilpa/tool-runtime/commit/62f0877096094de1676740e80f8a3ae508f6bbb0))


### Bug Fixes

* a session can hold more than one yes ([#20](https://github.com/getmilpa/tool-runtime/issues/20)) ([9725e34](https://github.com/getmilpa/tool-runtime/commit/9725e34591cd49e52099eb812f37bae5434bbee8))
* **capability:** declara el contrato de cada id que provee ([68be347](https://github.com/getmilpa/tool-runtime/commit/68be347bd908ca25e8e497006dca113b395c2f64))
* **deps:** el pin de milpa/core acepta la linea 0.7 ([acd42a9](https://github.com/getmilpa/tool-runtime/commit/acd42a9dd49d7f7b2e2348dd11309b7965ec9cb0))
* **docs:** family-coherent links + footer credit color on the docs site ([d0b1031](https://github.com/getmilpa/tool-runtime/commit/d0b10313a6f0af603eccfd239bfa7549440510e0))
* el límite de contexto lo gana el prefijo más largo, no el primero (77.8% -&gt; 91.0%) ([91c6bf9](https://github.com/getmilpa/tool-runtime/commit/91c6bf9873f37fc48ca3261f7f253658953857dd))
* enforce active withdrawal before tool execution ([fb3f515](https://github.com/getmilpa/tool-runtime/commit/fb3f515bec8b67a33122bb0bf9cab71b25f95ced))
* **manifest:** upgrade capability briefing, contracts, and metadata ([#65](https://github.com/getmilpa/tool-runtime/issues/65)) ([1863292](https://github.com/getmilpa/tool-runtime/commit/1863292917cf36fe17dc573190a882be7a281b32))
* receive milpa/core 0.6 — pin bump ([0683c0f](https://github.com/getmilpa/tool-runtime/commit/0683c0f0003a9f282d3ba828a934ce174dff8f28))
* refuse active withdrawals before the tool gate and handler ([c365aaa](https://github.com/getmilpa/tool-runtime/commit/c365aaa12c0671ea433256e8a3e40029a546dbb5))
* **schema:** honor nullable, union types, nested object properties, and Param clamps ([#63](https://github.com/getmilpa/tool-runtime/issues/63)) ([aa50be5](https://github.com/getmilpa/tool-runtime/commit/aa50be5c226d6222ff22980ea125ba4ee3942570))
* separate confirm_token before closed-schema validation and add executeWith ([#69](https://github.com/getmilpa/tool-runtime/issues/69)) ([b653e0f](https://github.com/getmilpa/tool-runtime/commit/b653e0f56c3e8dfe901c6dfa3401e7e6d02b62eb))
* serialize empty properties as a JSON object, not an array ([1873966](https://github.com/getmilpa/tool-runtime/commit/18739668590673a725cd0a18a8e7743cfee0060c))
* **tool-runtime:** use CanonicalJson SORT_STRING in OperationAuthorization and deprecate CliRenderer ([#67](https://github.com/getmilpa/tool-runtime/issues/67)) ([488dc67](https://github.com/getmilpa/tool-runtime/commit/488dc67f2c4d4b2e74c7e9dbc0681745186f97b4))
* what a gated call records keeps the shape the model gateway always recorded ([#35](https://github.com/getmilpa/tool-runtime/issues/35)) ([5e09fcf](https://github.com/getmilpa/tool-runtime/commit/5e09fcfdc7808b682178f71f04cb07553f5aa32c))
* what Composer installs carries no tests, nor a machine's name or key with them ([#53](https://github.com/getmilpa/tool-runtime/issues/53)) ([1820c7d](https://github.com/getmilpa/tool-runtime/commit/1820c7da0bb3fcfa6cbf4a1c93a2ff99d00c10bd))


### Miscellaneous Chores

* release 0.1.0 ([93ae566](https://github.com/getmilpa/tool-runtime/commit/93ae5663a966090e600ed30b2dcbe39fc403bef4))
* release 0.5.1 ([6ca7425](https://github.com/getmilpa/tool-runtime/commit/6ca742572961a7952103564a38968a241a7503a3))

## [0.19.5](https://github.com/getmilpa/tool-runtime/compare/v0.19.4...v0.19.5) (2026-12-18)


### Bug Fixes

* **tool-runtime:** separate undeclared `confirm_token` before schema validation on closed schemas (`additionalProperties: false`) and expose unified `ToolRegistry::executeWith()` pre-dispatch pipeline for custom executors

## [0.19.4](https://github.com/getmilpa/tool-runtime/compare/v0.19.3...v0.19.4) (2026-12-16)


### Bug Fixes

* **tool-runtime:** use CanonicalJson SORT_STRING in OperationAuthorization and deprecate CliRenderer ([#67](https://github.com/getmilpa/tool-runtime/issues/67)) ([488dc67](https://github.com/getmilpa/tool-runtime/commit/488dc67f2c4d4b2e74c7e9dbc0681745186f97b4))

## [0.19.3](https://github.com/getmilpa/tool-runtime/compare/v0.19.2...v0.19.3) (2026-12-16)


### Bug Fixes

* **manifest:** upgrade capability briefing, contracts, and metadata ([#65](https://github.com/getmilpa/tool-runtime/issues/65)) ([1863292](https://github.com/getmilpa/tool-runtime/commit/1863292917cf36fe17dc573190a882be7a281b32))

## [0.19.2](https://github.com/getmilpa/tool-runtime/compare/v0.19.1...v0.19.2) (2026-12-15)


### Bug Fixes

* **schema:** honor nullable, union types, nested object properties, and Param clamps ([#63](https://github.com/getmilpa/tool-runtime/issues/63)) ([aa50be5](https://github.com/getmilpa/tool-runtime/commit/aa50be5c226d6222ff22980ea125ba4ee3942570))

## [0.19.1](https://github.com/getmilpa/tool-runtime/compare/v0.19.0...v0.19.1) (2026-10-08)


### Bug Fixes

* what Composer installs carries no tests, nor a machine's name or key with them ([#53](https://github.com/getmilpa/tool-runtime/issues/53)) ([1820c7d](https://github.com/getmilpa/tool-runtime/commit/1820c7da0bb3fcfa6cbf4a1c93a2ff99d00c10bd))

## [0.19.0](https://github.com/getmilpa/tool-runtime/compare/v0.18.0...v0.19.0) (2026-09-30)


### Features

* **identity:** name why a signature established nobody ([#48](https://github.com/getmilpa/tool-runtime/issues/48)) ([b93612c](https://github.com/getmilpa/tool-runtime/commit/b93612c25f61b4e16a45d533e32f32b00f44bb42))

## [0.18.0](https://github.com/getmilpa/tool-runtime/compare/v0.17.1...v0.18.0) (2026-09-16)


### Features

* carry result budgets through governed tool calls ([16b28dd](https://github.com/getmilpa/tool-runtime/commit/16b28dd0aed63fafbf19f2697f5102a8b1189128))
* carry result budgets through governed tool calls ([9166860](https://github.com/getmilpa/tool-runtime/commit/91668609d208b5d98eda21737d44b8c3cb511a92))

## [0.17.1](https://github.com/getmilpa/tool-runtime/compare/v0.17.0...v0.17.1) (2026-09-13)


### Bug Fixes

* enforce active withdrawal before tool execution ([fb3f515](https://github.com/getmilpa/tool-runtime/commit/fb3f515bec8b67a33122bb0bf9cab71b25f95ced))
* refuse active withdrawals before the tool gate and handler ([c365aaa](https://github.com/getmilpa/tool-runtime/commit/c365aaa12c0671ea433256e8a3e40029a546dbb5))

## [0.17.0](https://github.com/getmilpa/tool-runtime/compare/v0.15.0...v0.17.0) (2026-09-12)


### Features

* **policy:** judge concrete calls before consent ([3a24399](https://github.com/getmilpa/tool-runtime/commit/3a24399465a4ebfdbadffa566a80fe8867e57d92))

## [0.15.0](https://github.com/getmilpa/tool-runtime/compare/v0.14.0...v0.15.0) (2026-09-08)


### Features

* the manifest names the holder, so a process that never builds an emitter still knows its events ([#40](https://github.com/getmilpa/tool-runtime/issues/40)) ([beba641](https://github.com/getmilpa/tool-runtime/commit/beba641120d0143bd5c2bd0bcfeaec2901b898ee))

## [0.14.0](https://github.com/getmilpa/tool-runtime/compare/v0.13.1...v0.14.0) (2026-09-08)


### Features

* the events declare themselves — every tool.* and verification.* name is declared to the dispatcher ([#38](https://github.com/getmilpa/tool-runtime/issues/38)) ([39edbf0](https://github.com/getmilpa/tool-runtime/commit/39edbf0cbf63811d3d724b2cd7231324a6e8b468))

## [0.13.1](https://github.com/getmilpa/tool-runtime/compare/v0.13.0...v0.13.1) (2026-09-08)


### Bug Fixes

* what a gated call records keeps the shape the model gateway always recorded ([#35](https://github.com/getmilpa/tool-runtime/issues/35)) ([5e09fcf](https://github.com/getmilpa/tool-runtime/commit/5e09fcfdc7808b682178f71f04cb07553f5aa32c))

## [0.13.0](https://github.com/getmilpa/tool-runtime/compare/v0.12.0...v0.13.0) (2026-09-08)


### Features

* the gate lives here — ToolCallGate, ToolCallRecorder, ToolCallRefused and GatedToolCalls ([#33](https://github.com/getmilpa/tool-runtime/issues/33)) ([3837671](https://github.com/getmilpa/tool-runtime/commit/38376716fcaa809c03c0ff046a28c54cd922dbfe))

## [0.12.0](https://github.com/getmilpa/tool-runtime/compare/v0.11.0...v0.12.0) (2026-08-18)


### Features

* the granted verdict travels to the run instead of dying at the banner ([#29](https://github.com/getmilpa/tool-runtime/issues/29)) ([eba03a7](https://github.com/getmilpa/tool-runtime/commit/eba03a708b888d92b6598f1f04d537eb664fde92))

## [0.9.2](https://github.com/getmilpa/tool-runtime/compare/v0.9.1...v0.9.2) (2026-08-04)


### Bug Fixes

* **capability:** declara el contrato de cada id que provee ([68be347](https://github.com/getmilpa/tool-runtime/commit/68be347bd908ca25e8e497006dca113b395c2f64))

## [0.9.1](https://github.com/getmilpa/tool-runtime/compare/v0.9.0...v0.9.1) (2026-08-01)


### Bug Fixes

* **deps:** el pin de milpa/core acepta la linea 0.7 ([acd42a9](https://github.com/getmilpa/tool-runtime/commit/acd42a9dd49d7f7b2e2348dd11309b7965ec9cb0))

## [0.9.0](https://github.com/getmilpa/tool-runtime/compare/v0.8.0...v0.9.0) (2026-07-30)


### Features

* the TUI gets its own channel ([91304d1](https://github.com/getmilpa/tool-runtime/commit/91304d165ea6106fd7abdb2a3dd2308da8c63e80))

## [0.8.0](https://github.com/getmilpa/tool-runtime/compare/v0.7.0...v0.8.0) (2026-07-28)


### ⚠ BREAKING CHANGES

* consent on the cli channel is a signature that names the call

### Features

* consent on the cli channel is a signature that names the call ([68d9601](https://github.com/getmilpa/tool-runtime/commit/68d9601cbc3a43568f9995f2f5d8fbb0564970c7))

## [0.7.0](https://github.com/getmilpa/tool-runtime/compare/v0.6.0...v0.7.0) (2026-07-28)


### Features

* attribute local actions to the operator the OS reports ([8b553b1](https://github.com/getmilpa/tool-runtime/commit/8b553b117cee775d590c6256f0396f0eb1379c47))
* Inspection, y PolicyGate/ToolRegistry al día con la fuente ([c24d75e](https://github.com/getmilpa/tool-runtime/commit/c24d75e0d1260731e101fcbcddbf1593ee6818e0))


### Bug Fixes

* el límite de contexto lo gana el prefijo más largo, no el primero (77.8% -&gt; 91.0%) ([91c6bf9](https://github.com/getmilpa/tool-runtime/commit/91c6bf9873f37fc48ca3261f7f253658953857dd))

## [0.6.0](https://github.com/getmilpa/tool-runtime/compare/v0.5.2...v0.6.0) (2026-07-14)


### Features

* ToolContext::web + unknown channel fails closed ([62f0877](https://github.com/getmilpa/tool-runtime/commit/62f0877096094de1676740e80f8a3ae508f6bbb0))

## [0.5.2](https://github.com/getmilpa/tool-runtime/compare/v0.5.1...v0.5.2) (2026-07-12)


### Bug Fixes

* receive milpa/core 0.6 — pin bump ([0683c0f](https://github.com/getmilpa/tool-runtime/commit/0683c0f0003a9f282d3ba828a934ce174dff8f28))

## [0.5.1](https://github.com/getmilpa/tool-runtime/compare/v0.5.0...v0.5.1) (2026-07-09)


### Features

* object-shaped tool parameters via #[Param(type: object)] ([4f75d6b](https://github.com/getmilpa/tool-runtime/commit/4f75d6b62b6aa7fb179f8bb14d84ea8caabdc312))


### Miscellaneous Chores

* release 0.5.1 ([6ca7425](https://github.com/getmilpa/tool-runtime/commit/6ca742572961a7952103564a38968a241a7503a3))

## [0.5.0](https://github.com/getmilpa/tool-runtime/compare/v0.4.0...v0.5.0) (2026-07-08)


### ⚠ BREAKING CHANGES

* tool lifecycle events — tool.executing (interceptable) / executed / failed

### Features

* tool lifecycle events — tool.executing (interceptable) / executed / failed ([f6c2878](https://github.com/getmilpa/tool-runtime/commit/f6c2878f5b4badc794ee4deaf4df03789564316c))

## [0.4.0](https://github.com/getmilpa/tool-runtime/compare/v0.3.0...v0.4.0) (2026-07-08)


### ⚠ BREAKING CHANGES

* resolve verifications by request id (core 0.4 seam)

### Features

* resolve verifications by request id (core 0.4 seam) ([368fe8f](https://github.com/getmilpa/tool-runtime/commit/368fe8fa7b81e8e694503ca0387f51e9aa69db69))

## [0.3.0](https://github.com/getmilpa/tool-runtime/compare/v0.2.1...v0.3.0) (2026-07-08)


### ⚠ BREAKING CHANGES

* split verification into request/resolve tools, stdio context, self-explaining denials

### Features

* split verification into request/resolve tools, stdio context, self-explaining denials ([2107455](https://github.com/getmilpa/tool-runtime/commit/21074552674cceae190bb718a6a351f7572465b6))

## [0.2.1](https://github.com/getmilpa/tool-runtime/compare/v0.2.0...v0.2.1) (2026-07-08)


### Bug Fixes

* serialize empty properties as a JSON object, not an array ([1873966](https://github.com/getmilpa/tool-runtime/commit/18739668590673a725cd0a18a8e7743cfee0060c))

## [0.2.0](https://github.com/getmilpa/tool-runtime/compare/v0.1.0...v0.2.0) (2026-07-07)


### ⚠ BREAKING CHANGES

* direct human_verify (no double gate) + typed tool listings

### Features

* direct human_verify (no double gate) + typed tool listings ([6442fb3](https://github.com/getmilpa/tool-runtime/commit/6442fb3ed92e8a76b085571a2d375585f10b1ac8))


### Bug Fixes

* **docs:** family-coherent links + footer credit color on the docs site ([d0b1031](https://github.com/getmilpa/tool-runtime/commit/d0b10313a6f0af603eccfd239bfa7549440510e0))

## 0.1.0 (2026-07-07)


### Features

* milpa/tool-runtime initial public release ([730f08f](https://github.com/getmilpa/tool-runtime/commit/730f08f1669a07890570dd3f849f6c807dbd42eb))


### Miscellaneous Chores

* release 0.1.0 ([93ae566](https://github.com/getmilpa/tool-runtime/commit/93ae5663a966090e600ed30b2dcbe39fc403bef4))
