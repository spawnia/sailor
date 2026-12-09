Run `make help` for targets. `make it` runs the full suite.

Codegen flow: `Console/CodegenCommand` → `Codegen/Generator` → `OperationBuilder` / `ObjectLikeBuilder` → `Writer`.
Runtime flow: `MyOperation::execute()` → `Operation::executeOperation()` → `Client` → `Response` → typed `Result`.

## Examples as golden files

Each directory in `examples/` is a self-contained project that doubles as fixture, documentation and integration test.
`expected/` holds the committed golden output, `generated/` is gitignored.
`tests/Integration/CodegenTest.php` regenerates every example and asserts it matches `expected/`.

After changing codegen, run `make test`, inspect the diffs, then `make approve`, and commit the updated `expected/` files with the code.
`make validate-examples` runs each example as a real project, so run it after changes that affect generated code at runtime.

## Conventions

- Prefer `protected` over `private`, so subclasses can extend.
- Assert with static calls, `self::assertSame()`.
- The base `TestCase` brings Mockery and the Sailor mock traits.
