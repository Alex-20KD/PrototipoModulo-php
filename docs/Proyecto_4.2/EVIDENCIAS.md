# Evidencias del workflow

Las ejecuciones se obtienen del mismo pull request contra `main`. La primera contiene un fallo controlado en una prueba existente; el siguiente commit restaura la aserción correcta.
El pull request #37 se cerró después; no queda ningún pull request abierto.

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

URL: <https://github.com/Alex-20KD/PrototipoModulo-php/actions/runs/47704985527>

Commit correctivo: `cd25231b17c84287472f7a6d7c320bd10ceea00c`.

Fragmento del paso `Run tests`:

```text
PASS Tests\Feature\StaffAuthTest
Tests: 68 passed (257 assertions).
```

Los jobs `lint` y `tests` pasaron. `deploy` se omitió como se esperaba porque la ejecución fue de un pull request; ese job solo se habilita en un `push` a `main`.

## Corrección

El fallo controlado del commit `d282461e3032ffe7f829a02e94834ec0588441af` cambió temporalmente la aserción de la prueba unitaria de ejemplo de `assertTrue(true)` a `assertTrue(false)`. El commit correctivo `cd25231b17c84287472f7a6d7c320bd10ceea00c` restauró la aserción original. Por eso la prueba y la suite pasaron después; no cambió el comportamiento de la aplicación.

## Estado del job `deploy`

El job `deploy` todavía no se ha ejecutado. Ambas ejecuciones fueron de pull request, por lo que quedó omitido. Para demostrarlo en ejecución, el pull request debe fusionarse a `main`; entonces un evento `push` ejecutará `deploy` únicamente si `lint` y `tests` pasan. Sin ese push, el despliegue queda explícitamente sin ejecutar.
