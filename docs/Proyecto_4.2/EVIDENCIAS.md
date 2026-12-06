# Evidencias del workflow

Las ejecuciones se obtienen del mismo pull request contra `main`. La primera contiene un fallo controlado en una prueba existente; el siguiente commit restaura la aserción correcta.

## Ejecución fallida

URL: <https://github.com/Alex-20KD/PrototipoModulo-php/actions/runs/47704856210>

Commit del fallo controlado: `d282461e3032ffe7f829a02e94834ec0588441af`.

Fragmento del paso `Run tests`:

```text
FAIL Tests\Unit\ExampleTest
Failed asserting that false is true.
Tests: 1 failed, 67 passed (257 assertions).
```

El job `lint` pasó y el job `deploy` se omitió porque esta ejecución fue de un pull request, no de un push a `main`.

## Ejecución satisfactoria

Pendiente del commit correctivo en el mismo pull request.

## Corrección

El fallo controlado cambió temporalmente la aserción de la prueba unitaria de ejemplo de `assertTrue(true)` a `assertTrue(false)`. La prueba falló porque la condición esperada no se cumplía. El commit correctivo restaura la aserción original; la suite debe pasar porque el test comprueba su condición verdadera y el código de la aplicación no se modifica.
