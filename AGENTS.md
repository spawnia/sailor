Run `make help` for targets. `make it` runs the full suite, approving examples before testing, so after a codegen change run `make test` and inspect its diffs first.

Codegen flow: `Console/CodegenCommand` → `Codegen/Generator` → `OperationBuilder` / `ObjectLikeBuilder` → `Writer`.
Runtime flow: `MyOperation::execute()` → `Operation::executeOperation()` → `Client` → `Response` → typed `Result`.

## Examples as golden files

Each example in `tests/Examples.php` `EXAMPLES` is a self-contained project in `examples/` that doubles as fixture, documentation and integration test.
`expected/` holds the committed golden output, `generated/` is gitignored.
`tests/Integration/CodegenTest.php` regenerates every example and asserts it matches `expected/`.

After changing codegen, run `make test`, inspect the diffs, then `make approve`, and commit the updated `expected/` files with the code.
`make validate-examples` runs each example as a real project, so run it after every codegen or runtime change.

## Conventions

- Use `protected` over `private`, so subclasses can extend.
- Assert with static calls, `self::assertSame()`.
