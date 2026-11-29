# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [Semantic Versioning](https://semver.org/).

## [0.1.1] - 2026-11-29

### Changed
- Renamed plugin (formerly RTL Doctor); removed bundled translations. Translations are now handled by translate.wordpress.org.

## [0.1.0] - 2026-11-15

### Added
- CSS scanner (Tools > Mirrora RTL Audit): finds physical-direction CSS in the active theme and active plugins and suggests logical-property fixes. Findings are marked as covered when WordPress loads an RTL companion stylesheet.
- Page audit (admin bar): highlights live RTL problems on the front end, such as letter-spacing on Arabic text, punctuation on the wrong side, unmirrored arrows and LTR fields without `dir="ltr"`.
- RTL preview: a per-user toggle that shows the front end in RTL so an LTR site can be audited. Visitors are not affected.
- Arabic translation of the admin screens and the page audit.
