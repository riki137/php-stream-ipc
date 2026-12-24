# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 2026-12-24

### Changed
- Optimized `NativeIpcPeer` for many short-lived processes: finished ones are dropped from the event loop as soon as they close their pipes. 60 finished processes used to cost 5.3 s of CPU while waiting for one more, now it's 0.1 s
- Sessions clean up after themselves and free their pipes when the other side exits
- `NativeIpcPeer::tick()` sleeps through its timeout when there are no open streams

### Fixed
- A process that dies in the middle of a message is handled as a closed stream, `tick()` used to wait for the rest forever

## [1.0.0] - 2025-08-13

Seems stable to me! Runs in production for a while now.

## [1.0.0-beta6] - 2025-06-24

### Added
- exception handling support to IpcSession

## [1.0.0-beta5] - 2025-06-24

### Added
- onException callback

## [1.0.0-beta4] - 2025-06-24

### Added
- InvalidStreamException in NativeIpcPeer::tick()

## [1.0.0-beta3] - 2025-06-18

### Added
- ErrorMessageException in ResponsePromise

## [1.0.0-beta2] - 2025-06-18

### Fixed
- IpcSession constructor fix
- phpstan
- readme

## [1.0.0-beta1] - 2025-06-18

### Added
- Initial beta release of the PHP Stream IPC library

[Unreleased]: https://github.com/riki137/php-stream-ipc/compare/1.0.1...main
[1.0.1]: https://github.com/riki137/php-stream-ipc/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta6...1.0.0
[1.0.0-beta6]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta5...1.0.0-beta6
[1.0.0-beta5]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta4...1.0.0-beta5
[1.0.0-beta4]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta3...1.0.0-beta4
[1.0.0-beta3]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta2...1.0.0-beta3
[1.0.0-beta2]: https://github.com/riki137/php-stream-ipc/compare/1.0.0-beta1...1.0.0-beta2
[1.0.0-beta1]: https://github.com/riki137/php-stream-ipc/releases/tag/1.0.0-beta1
