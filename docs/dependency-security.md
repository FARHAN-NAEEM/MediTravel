# Dependency security review - 2026-10-18

The maintenance release updates only compatible security dependencies: CommonMark, Flysystem, Symfony HTTP Foundation/YAML, Axios and source-map-js. A `postcss-selector-parser` 7.1.6 override removes GHSA-rj75-hqrm-r3gf from Tailwind 3's build chain; the production build and responsive UI are verified after this override.

## One temporary build-only exception

- Advisory: https://github.com/advisories/GHSA-vfj7-8cjw-p6xm
- Package: `braces` 3.0.3, no upstream patched release available on the review date.
- Risk: deeply nested attacker-controlled glob patterns can exhaust the Node process stack.
- Scope here: Tailwind/chokidar/micromatch/fast-glob consume checked-in build patterns, not patient requests or uploaded content. These modules are not imported by the browser entry point and Node build tooling does not run on the production PHP request path.
- Mitigations: reviewed repository configuration only; no user-supplied glob/CSS build input; CI runs have bounded timeouts. Do not expose the dev/build server publicly.
- Expiry: **2026-11-17 00:00 UTC**. Before then install an upstream patch or plan a tested toolchain migration; do not silently extend the exception.

`npm run audit:security` still fetches the complete npm audit report. It warns on this exact advisory and fails for new moderate-or-higher advisories, unexpected versions, any non-development occurrence of the affected dependency chain, failed/incomplete reports, or expiry. Its policy tests run first. Composer's full advisory gate remains unchanged. This is not a claim of a clean raw npm audit: the reviewed build-only advisory remains visible there.
