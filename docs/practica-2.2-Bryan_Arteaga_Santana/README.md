# Práctica 2.2 · Capa de intercambio de información semántica

**Estudiante:** Bryan Arteaga Santana  
**Curso / paralelo:** 8.º nivel / A  
**Materia:** IS-803  
**Rama:** `Bryan_Arteaga_Santana`  
**Repositorio:** <https://github.com/Alex-20KD/PrototipoModulo-php>  

Implementación individual sobre el proyecto de aula **MedTriaje**. El proceso elegido es el **registro y cierre de una atención médica**: el médico envía el relato clínico, los diagnósticos CIE-10, los antecedentes y las recetas; el backend valida, persiste y devuelve la consulta completa en JSON.

---

## 1. Proceso, actores y endpoint

| Elemento | Descripción |
|---|---|
| Proceso | Registro de atención médica y cierre de la consulta |
| Actor que envía | Médico autenticado (cliente web o aplicación móvil) |
| Actor que recibe | Paciente / historia clínica consultada desde otro cliente |
| Endpoint | `POST /api/doctor/appointments/{appointment}/complete` |
| Autenticación | Laravel Sanctum, token Bearer |
| Autorización | Solo el médico asignado a la cita (`AppointmentPolicy::complete`) |
| Persistencia | Cita, diagnósticos y recetas en MySQL, dentro de una transacción |

El endpoint reutiliza la lógica clínica que ya usaba la vista web del médico. Esa lógica se extrajo a `ClinicalAttentionService`, de modo que la web y la API comparten validación, reglas de negocio y persistencia.

La generación del comprobante PDF y su carga por SFTP no forma parte de este contrato JSON: se mantiene en el flujo existente y el comprobante se obtiene con `GET /api/doctor/pdf/{appointment}`. Así la respuesta de la consulta no depende de que el almacenamiento remoto esté disponible.

### Archivos principales

| Capa | Archivo |
|---|---|
| Ruta | `routes/api.php` |
| Controlador API | `app/Modules/Triage/Controllers/Api/DoctorController.php` |
| FormRequest | `app/Modules/Triage/Requests/StoreClinicalAttentionApiRequest.php` |
| Reglas compartidas | `app/Modules/Triage/Support/ClinicalAttentionRules.php` |
| DTO de solicitud | `app/Modules/Triage/DTO/ClinicalAttentionData.php` |
| DTOs anidados | `DiagnosisData.php`, `PrescriptionData.php` |
| Servicio | `app/Modules/Triage/Services/ClinicalAttentionService.php` |
| DTO de respuesta | `app/Modules/Triage/DTO/ClinicalAttentionResponseData.php` |
| DTOs anidados de respuesta | `DiagnosisResponseData.php`, `PrescriptionResponseData.php`, `VitalSignResponseData.php` |
| Regla de primera persona | `app/Rules/NoFirstPerson.php` |
| Diagrama | `docs/practica-2.2-Bryan_Arteaga_Santana/diagrama.png` |

---

## 2. Contrato JSON de solicitud

Ejemplo de solicitud válida:

```json
{
  "anamnesis": "Paciente refiere cefalea intensa de dos horas de evolución, sin náuseas ni vómito.",
  "physical_exam": "Paciente consciente, orientado, afebril, sin signos de focalización neurológica.",
  "diagnoses": [
    {
      "cie10_code": "R51",
      "diagnosis_type": "presuntivo_ingreso"
    }
  ],
  "ant_hta": false,
  "ant_hta_years": null,
  "ant_hta_treatment": false,
  "ant_hta_medication": null,
  "ant_dm": false,
  "ant_dm_years": null,
  "ant_dm_treatment": false,
  "ant_dm_medication": null,
  "ant_chronic": [],
  "ant_chronic_other": null,
  "ant_observations": "Sin antecedentes de importancia.",
  "prescriptions": [
    {
      "generic_name": "Paracetamol",
      "concentration": "500 mg",
      "form": "Tableta",
      "quantity": 10,
      "indications": "Tomar 1 tableta cada 8 horas por 3 días."
    }
  ]
}
```

| Campo | Tipo | ¿Obligatorio? | Significado |
|---|---|---|---|
| `anamnesis` | string (10–5000) | Sí | Relato clínico en tercera persona o como síntoma. No admite primera persona. |
| `physical_exam` | string \| null (máx. 2000) | No | Resultado del examen físico. |
| `diagnoses` | array (1–10) | Sí | Diagnósticos de la consulta. El primero queda como principal. |
| `diagnoses[].cie10_code` | string | Sí | Código CIE-10 existente en el catálogo. |
| `diagnoses[].diagnosis_type` | string enum | Sí | `presuntivo_ingreso`, `definitivo_ingreso`, `presuntivo_alta` o `definitivo_alta`. |
| `diagnoses[].is_primary` | boolean | No | Referencia del cliente; el servidor marca el primer diagnóstico como principal. |
| `ant_hta` | boolean | Sí | Indica si el paciente tiene hipertensión arterial. |
| `ant_hta_years` | integer \| null (1–100) | No | Años de evolución de la hipertensión. |
| `ant_hta_treatment` | boolean | No | Indica si recibe tratamiento para hipertensión. |
| `ant_hta_medication` | string \| null (máx. 200) | No | Medicamento usado para la hipertensión. |
| `ant_dm` | boolean | Sí | Indica si el paciente tiene diabetes mellitus. |
| `ant_dm_years` | integer \| null (1–100) | No | Años de evolución de la diabetes. |
| `ant_dm_treatment` | boolean | No | Indica si recibe tratamiento para diabetes. |
| `ant_dm_medication` | string \| null (máx. 200) | No | Medicamento usado para la diabetes. |
| `ant_chronic` | array de string \| null | No | Otros antecedentes: `tiroides`, `vih`, `ets`, `psiquiatrica`, `cancer`, `cardiopatia`, `otra`. |
| `ant_chronic_other` | string \| null (máx. 300) | No | Detalle cuando `ant_chronic` incluye `otra`. |
| `ant_observations` | string \| null (máx. 2000) | No | Observaciones adicionales de antecedentes. |
| `prescriptions` | array (máx. 20) \| null | No | Recetas médicas de la consulta. |
| `prescriptions[].generic_name` | string (máx. 200) | Sí, si hay recetas | Nombre genérico del medicamento. |
| `prescriptions[].concentration` | string (máx. 100) | Sí, si hay recetas | Concentración del medicamento. |
| `prescriptions[].form` | string (máx. 100) | Sí, si hay recetas | Forma farmacéutica (tableta, jarabe, etc.). |
| `prescriptions[].quantity` | integer (1–1000) | Sí, si hay recetas | Cantidad prescrita. |
| `prescriptions[].indications` | string (máx. 1000) | Sí, si hay recetas | Indicaciones para el paciente. |

> Las claves de error de validación son planas y conservan el índice, por ejemplo `prescriptions.0.quantity`. Esto permite que un cliente web o móvil resalte exactamente el campo inválido.

---

## 3. Contrato JSON de respuesta exitosa

La respuesta siempre usa el sobre estándar del proyecto: `status`, `message`, `data`.

Ejemplo de respuesta exitosa:

```json
{
  "status": true,
  "message": "Consulta médica registrada con éxito",
  "data": {
    "id": 1,
    "user_id": 1,
    "doctor_id": 1,
    "vital_signs_id": 1,
    "appointment_date": "2026-11-10T09:00:00Z",
    "status": "completed",
    "anamnesis": "Paciente refiere cefalea intensa de dos horas de evolución, sin náuseas ni vómito.",
    "physical_exam": "Paciente consciente, orientado, afebril, sin signos de focalización neurológica.",
    "cie10_code": "R51",
    "cie10_description": "Cefalea",
    "diagnosis_type": "presuntivo_ingreso",
    "diagnosis_type_label": "Presuntivo de Ingreso",
    "ant_hta": false,
    "ant_hta_years": null,
    "ant_hta_treatment": false,
    "ant_hta_medication": null,
    "ant_dm": false,
    "ant_dm_years": null,
    "ant_dm_treatment": false,
    "ant_dm_medication": null,
    "ant_chronic": [],
    "ant_chronic_other": null,
    "ant_observations": "Sin antecedentes de importancia.",
    "vital_signs": {
      "id": 1,
      "user_id": 1,
      "blood_pressure": "120/80",
      "heart_rate": 78,
      "weight_kg": 70.5,
      "height_cm": 175.0,
      "temperature": 36.5,
      "respiratory_rate": 16,
      "reason_for_consultation": "Cefalea intensa",
      "status": "assigned",
      "created_at": "2026-11-10T08:45:00Z",
      "updated_at": "2026-11-10T08:45:00Z"
    },
    "diagnoses": [
      {
        "id": 1,
        "cie10_code": "R51",
        "cie10_description": "Cefalea",
        "diagnosis_type": "presuntivo_ingreso",
        "is_primary": true
      }
    ],
    "prescriptions": [
      {
        "id": 1,
        "generic_name": "Paracetamol",
        "concentration": "500 mg",
        "form": "Tableta",
        "quantity": 10,
        "indications": "Tomar 1 tableta cada 8 horas por 3 días."
      }
    ],
    "created_at": "2026-11-10T08:50:00Z",
    "updated_at": "2026-11-10T09:00:00Z"
  }
}
```

### 3.1 Sobre de respuesta

| Campo | Tipo | ¿Obligatorio? | Significado |
|---|---|---|---|
| `status` | boolean (`true`) | Sí | Indica que la operación fue exitosa. |
| `message` | string | Sí | Mensaje legible para el cliente. |
| `data` | object | Sí | Consulta médica registrada. |

### 3.2 Objeto `data`

| Campo | Tipo | ¿Obligatorio? | Significado |
|---|---|---|---|
| `id` | integer | Sí | Identificador de la cita. |
| `user_id` | integer | Sí | Paciente atendido. |
| `doctor_id` | integer | Sí | Médico que registró la atención. |
| `vital_signs_id` | integer \| null | Sí | Signos vitales asociados por triaje. |
| `appointment_date` | string ISO-8601 UTC | Sí | Fecha y hora de la cita. |
| `status` | string (`completed`) | Sí | La consulta quedó cerrada. |
| `anamnesis` | string | Sí | Relato clínico guardado. |
| `physical_exam` | string \| null | Sí | Examen físico guardado. |
| `cie10_code` | string | Sí | Código del diagnóstico principal. |
| `cie10_description` | string | Sí | Descripción oficial del CIE-10. |
| `diagnosis_type` | string enum | Sí | Tipo del diagnóstico principal. |
| `diagnosis_type_label` | string | Sí | Etiqueta legible del tipo de diagnóstico. |
| `ant_hta`, `ant_dm` | boolean | Sí | Presencia de hipertensión / diabetes. |
| `ant_*_years`, `ant_*_treatment`, `ant_*_medication` | integer/boolean/string \| null | Sí | Detalle de cada antecedente. |
| `ant_chronic` | array de string | Sí | Antecedentes crónicos seleccionados. |
| `ant_chronic_other` | string \| null | Sí | Detalle de “otra”. |
| `ant_observations` | string \| null | Sí | Observaciones de antecedentes. |
| `vital_signs` | object \| null | Sí | Signos vitales (`id`, `user_id`, `blood_pressure`, `heart_rate`, `weight_kg`, `height_cm`, `temperature`, `respiratory_rate`, `reason_for_consultation`, `status`, `created_at`, `updated_at`). |
| `diagnoses` | array de object | Sí | Cada elemento: `id`, `cie10_code`, `cie10_description`, `diagnosis_type`, `is_primary`. |
| `prescriptions` | array de object | Sí | Cada elemento: `id`, `generic_name`, `concentration`, `form`, `quantity`, `indications`. |
| `created_at`, `updated_at` | string ISO-8601 UTC | Sí | Auditoría del registro. |

### 3.3 Contrato de error de validación (422)

| Campo | Tipo | Significado |
|---|---|---|
| `status` | boolean (`false`) | La operación no se ejecutó. |
| `message` | string | “Los datos proporcionados no son válidos”. |
| `data` | object | Mapa `campo → [mensajes]`. Las claves pueden ser rutas con índice. |

Ejemplo real:

```json
{
  "status": false,
  "message": "Los datos proporcionados no son válidos",
  "data": {
    "prescriptions.0.quantity": [
      "La cantidad prescrita debe ser un número entero."
    ]
  }
}
```

---

## 4. Códigos HTTP

| Código | Cuándo ocurre | Cuerpo |
|---|---|---|
| `200 OK` | La consulta se registra y la cita pasa a `completed`. | Sobre exitoso + `data` completo. |
| `401 Unauthorized` | Falta el token o es inválido. | `status=false`, mensaje de no autenticado. |
| `403 Forbidden` | El médico autenticado no es el asignado a la cita. | `status=false`. |
| `409 Conflict` | La cita ya estaba `completed`; no se permite sobrescribirla. | `status=false`, mensaje de conflicto. |
| `422 Unprocessable Content` | Falla la validación de campos, tipos, longitudes, CIE-10 o primera persona. | `status=false` + detalle por campo. |

El `409` se evalúa dentro de la transacción con `lockForUpdate`, por lo que dos solicitudes simultáneas no pueden completar la misma cita dos veces.

---

## 5. Serialización y deserialización

### Solicitud (JSON → objetos tipados)

1. El cliente envía `Content-Type: application/json`.
2. Laravel convierte el cuerpo a un arreglo y `StoreClinicalAttentionApiRequest` aplica las reglas compartidas de `ClinicalAttentionRules`.
3. `ClinicalAttentionData::fromRequest($request)` toma únicamente los datos validados y construye un DTO `readonly`.
4. Los arreglos anidados se convierten en `DiagnosisData[]` y `PrescriptionData[]`; los valores opcionales se normalizan (`''` y `null` se unifican, los numéricos se castean a `int`).
5. El servicio recibe objetos tipados, no arreglos sueltos, y persiste en una transacción.

### Respuesta (modelos Eloquent → JSON)

1. `ClinicalAttentionService` devuelve la cita actualizada con sus relaciones.
2. `ClinicalAttentionResponseData::fromModel($appointment)` mapea la cita, los signos vitales, los diagnósticos y las recetas a DTOs de respuesta `readonly`.
3. Cada DTO implementa `JsonSerializable`; `toArray()` define explícitamente los nombres snake_case y los tipos del contrato.
4. Las fechas se serializan con `toIso8601ZuluString()` (UTC, terminación `Z`), los enteros permanecen enteros y los nulos se incluyen explícitamente.
5. `ApiResponseTrait` envuelve el DTO en `{status, message, data}`.

**Por qué importa:** sin contrato, un cliente podría enviar `quantity` como texto, interpretar `status` de otra forma o asumir que un campo opcional siempre existe. Con los DTOs y este contrato documentado, ambos clientes conocen los mismos nombres, tipos, obligatoriedad y significado; un cambio incompatible se detecta al revisar el DTO y las pruebas manuales del endpoint.

### Campos que podrían interpretarse distinto sin contrato

| Campo | Interpretación ambigua | Regla del contrato |
|---|---|---|
| `prescriptions[].quantity` | Un cliente podría enviarlo como texto (`"10"`) y otro como número (`10`). | Debe ser un entero; si llega como texto, responde `422` con `prescriptions.0.quantity`. |
| `appointment_date`, `created_at`, `updated_at` | Cada cliente podría usar una zona horaria o formato distinto. | Se devuelven en ISO-8601 UTC, con terminación `Z`. |
| Campos opcionales como `physical_exam` o `vital_signs` | Un cliente podría omitirlos y otro esperar que siempre existan. | Siempre se incluyen en la respuesta; si no hay dato, llegan como `null`. |
| `status` | Podría confundirse con el estado de la cita antes de completarla. | En la respuesta exitosa siempre es `completed`; la cita cerrada ya no admite cambios (`409`). |
| `diagnoses[].is_primary` | El cliente podría creer que su valor enviado manda. | El servidor marca como principal el primer diagnóstico del arreglo. |
| Claves de error | Un cliente podría esperar un objeto anidado por campo. | Las claves son rutas planas, por ejemplo `prescriptions.0.quantity`. |

---

## 6. Diagrama de flujo

![Diagrama cliente → API → servicio → respuesta](diagrama.png)

Fuente Mermaid: `diagrama.mmd`.

```mermaid
flowchart LR
    A["Cliente web / móvil<br/>JSON de la consulta"] -->|"POST /api/doctor/appointments/{id}/complete"| B["API Laravel<br/>Ruta + FormRequest"]
    B -->|"DTO tipado"| C["ClinicalAttentionService<br/>Transacción"]
    C -->|"INSERT / UPDATE"| D[("MySQL<br/>cita, diagnósticos, recetas")]
    D --> E["Response DTO<br/>Serializa el contrato"]
    E -->|"HTTP 200 / 422 / 409"| A
    F["Contrato documentado<br/>DTOs de solicitud y respuesta"] -.-> B
    F -.-> E
```

---

## 7. Cómo ejecutar el proyecto

### Requisitos

- Docker y Docker Compose.
- Puertos `8080` (aplicación) y `3306` (MySQL) disponibles, según `docker-compose.yml`.

### Levantar el entorno

```bash
docker compose up -d --build
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
```

Aplicación: <http://localhost:8080>  
API: <http://localhost:8080/api>

### Credenciales demo

Son cuentas ficticias del seeder, no credenciales reales. No uses tokens reales ni datos personales en las capturas.

| Rol | Correo | Contraseña |
|---|---|---|
| Médico | `medico@medtriaje.test` | `password123` |
| Enfermería | `enfermera@medtriaje.test` | `password123` |
| Recepción | `recepcion@medtriaje.test` | `password123` |

### Ejecutar los casos

Las pruebas se hacen manualmente en Postman contra el endpoint documentado. El detalle de cada caso y sus resultados esperados está en la sección 8.

---

## 8. Resumen de las pruebas

| Caso | Condición | Resultado esperado |
|---|---|---|
| P1 | JSON válido con campos obligatorios | `200`, `status=true`, cita `completed` y contrato de respuesta completo. |
| P2 | Falta `anamnesis` | `422`, `data.anamnesis` con el mensaje y sin persistir. |
| P3 | `prescriptions[0].quantity` llega como texto | `422`, `data["prescriptions.0.quantity"]` y sin persistir. |
| Extra | Reenviar P1 sobre una cita completada | `409`, la cita cerrada no se puede sobrescribir. |

Las tres pruebas exigidas son **P1, P2 y P3**; la fila **Extra** es una verificación opcional del cierre de la atención.

Para reproducirlas, usa como base el JSON de la sección 2:

- **P2:** elimina por completo la propiedad `anamnesis`.
- **P3:** cambia `"quantity": 10` por `"quantity": "diez"`.
- **P1:** envía el JSON completo de la sección 2.

Las capturas de P1, P2 y P3 se incluyen en el documento de entrega. Cada captura muestra la request enviada, el código HTTP y el cuerpo de respuesta; en P2 y P3 además se comprueba en base de datos que la cita siguió en estado `scheduled`, sin diagnósticos ni recetas.

---

## 9. Reflexión individual

**¿Qué problema de integración resolviste?**  
La atención médica se registraba por la vista web, pero los clientes web y móvil no tenían un contrato JSON explícito para hacerlo. Sin ese contrato, cada cliente podía nombrar o tipar distinto los campos (por ejemplo, `quantity` como texto), ignorar campos obligatorios o asumir que los opcionales siempre venían. Se definió un endpoint único, DTOs tipados y un contrato JSON documentado para que ambos clientes interpreten igual los datos.

**¿Qué decisión técnica tomaste y por qué?**  
Se usaron DTOs `readonly` para la solicitud y la respuesta, reglas de validación compartidas con la vista web y un servicio transaccional. Los DTOs documentan y garantizan el contrato; al reutilizar las mismas reglas se evita duplicar validaciones entre web y API, y el servicio centraliza la persistencia de la cita, los diagnósticos y las recetas.

**¿Cómo verificaste que la solución funciona en tu proyecto?**  
Con pruebas manuales sobre el endpoint (P1, P2 y P3), la verificación en base de datos de que los casos inválidos no persisten, la prueba extra de conflicto `409` y la revisión del contrato documentado en este README. En P2 y P3 se comprueba además que la cita sigue `scheduled`, sin diagnósticos ni recetas.

---

## 10. Entrega y acceso del profesor

- El trabajo está en la rama `Bryan_Arteaga_Santana`, aislado de `main`.
- Para entregar el enlace, haz commit y push de la rama. **No se necesita Pull Request** para que el profesor pruebe: puede clonar el repositorio, cambiar a la rama y ejecutar las pruebas manuales. `main` no se modifica y no hay despliegue a producción.
- Si más adelante se abre un PR, tampoco se fusiona automáticamente: producción solo cambia si alguien hace merge a `main` y despliega.

Comandos que usaría el profesor:

```bash
git clone -b Bryan_Arteaga_Santana https://github.com/Alex-20KD/PrototipoModulo-php.git
cd PrototipoModulo-php
docker compose up -d --build
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
```

Después puede ejecutar las pruebas manuales en Postman con los casos P1, P2 y P3 descritos en este README.

---

## 11. Capturas y documento Word

Las tres capturas de P1, P2 y P3 se incorporan al documento de entrega. La documentación del contrato y la explicación de serialización/deserialización permanecen en este README.
