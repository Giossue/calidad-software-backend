# Feature Specification: Monitoreo

## Problem

El administrador necesita poder responder «¿quién hizo qué y cuándo?» sobre los
datos del sistema y sobre quién entró y salió, sin revisar la base de datos a
mano.

## Users

- Administrador: único rol con acceso. Consulta y filtra la bitácora; no puede
  editarla ni eliminarla (es de solo lectura).

## Business Rules

- Se registra automáticamente la creación, edición y eliminación de los
  modelos de negocio listados en `config('monitoring.models')` — identidad,
  catálogo académico y procesos clave de tutoría/titulación. Deliberadamente
  no se registran notas ni asistencia individuales (se generan en masa, una
  por estudiante por evaluación/clase), cargas masivas, ni datos derivados que
  se recalculan solos: ahogarían la bitácora de ruido sin aportar valor.
- Solo se registra una escritura si ocurre dentro de una petición HTTP
  autenticada (hay una Route resuelta): la de un seeder, un comando artisan o
  un job de cola no genera entrada.
- Se registran también 3 eventos de autenticación: inicio de sesión exitoso,
  intento fallido (credenciales incorrectas) y cierre de sesión. El inicio de
  sesión se registra en el punto donde se emite el token de acceso — cubre
  tanto el login directo como el login tras superar el desafío de dos
  factores — porque este backend nunca dispara
  `Illuminate\Auth\Events\Login/Failed/Logout` (el login se verifica a mano,
  no vía `Auth::attempt()`). Su `context` suma, además de `ip` (ya en su
  propia columna), la cabecera `X-Forwarded-For` tal cual llegó (`ip_proxy`)
  y la cadena completa que Laravel reconstruye (`ips`), para distinguir una
  IP de confianza de una falsificable si el backend corre detrás de un
  proxy — ver `App\Support\AuthNetworkContext`.
- Nunca se guarda una contraseña ni un secreto de doble factor en el contexto
  de un registro, sin importar el modelo (`config('monitoring.sensitive_fields')`).
- Un registro de monitoreo es inmutable: no se edita ni se borra desde la API.

## API / UI Surface

| Método | Ruta (`/api/v1/admin`) | Uso |
| --- | --- | --- |
| GET | `/monitoring` | Lista paginada, del más reciente al más antiguo. Filtros `type` (`info`\|`warning`\|`error`) y `search` (mensaje, usuario o IP). |
| GET | `/monitoring/{id}` | Detalle de un registro, incluido su `context` JSON. |

## Interface Decisions

- El apartado se llama «Monitoreo» en el menú del administrador (junto a
  Usuarios, Períodos Académicos, Facultades y Carreras).
- La lista muestra tipo (insignia), mensaje + usuario + IP, y fecha. Al abrir
  un registro se ve el detalle completo con un bloque de solo lectura con el
  JSON de contexto y un botón «Copiar».
- Sin acciones de edición ni eliminación en la interfaz: es un registro de
  auditoría, no un catálogo administrable.
