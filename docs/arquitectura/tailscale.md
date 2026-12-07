# Configuración de Tailscale — MedTriaje

Guía para conectar las PCs del proyecto con Tailscale cuando no están en la misma red. La configuración respeta la arquitectura de `docs/arquitectura/red.md`: el frontend solo habla con el proxy, el proxy solo habla con el backend, y el backend solo habla con la base de datos y el storage.

> Esta guía no reemplaza la topología física del documento de arquitectura. La adapta a un escenario donde las PCs están en redes distintas y se usa una red privada virtual para la demo.

## Resumen

- **Tailscale** crea una red privada virtual (VPN mesh con WireGuard). No es un switch físico: no une las PCs por capa 2, sino que les da una IP privada estable (`100.x.y.z`) y cifra el tráfico entre nodos.
- El **anfitrión/administrador** de la red Tailscale es la cuenta que crea la *tailnet* e invita o aprueba dispositivos. Puede ser cualquier integrante del equipo.
- Para que no todos puedan hablar con todos, se deben usar **ACLs de Tailscale** y publicar los puertos solo en la IP Tailscale de la PC de datos.

## Topología usada con Tailscale

| PC | Rol | SO recomendado en esta guía | Servicios | Puertos que expone |
|---|---|---|---|---|
| PC de datos (PC4 + PC5) | Base de datos + storage | Linux (Void Linux) | MySQL + SFTP en Docker | `3306`, `2222` |
| PC backend (PC3) | API Laravel, 2 instancias | Linux (CachyOS / Arch) | `app` y `app2` | `8080`, `8081` |
| PC proxy (PC1) | Proxy inverso / balanceador | Windows | NGINX | `80` |
| PC frontend (PC2) | Frontend web | Windows | Apache (XAMPP) | `8080` (local) / acceso por navegador |

La PC de datos solo levanta **base de datos y storage**. No levanta backend.

## Matriz de conexiones permitidas

| Origen | Destino | Permitir | Puerto | Motivo |
|---|---|---:|---|---|
| Frontend | Proxy | Sí | `80` | El navegador consume la API por el proxy. |
| Proxy | Backend | Sí | `8080`, `8081` | NGINX balancea a las dos instancias Laravel. |
| Backend | PC de datos | Sí | `3306`, `2222` | Laravel consulta MySQL y sube/descarga archivos por SFTP. |
| Frontend | Backend | No | - | El frontend no debe saltarse el proxy. |
| Frontend | DB / Storage | No | - | No debe acceder a datos internos. |
| Proxy | DB / Storage | No | - | El proxy no consulta datos. |
| PC de datos | Proxy / Frontend / Backend | No iniciar | - | Solo responde a conexiones del backend permitidas. |
| Backend | Frontend | No | - | No hace falta. |

## Nombres e IPs de ejemplo

Tailscale asigna una IP `100.x.y.z` a cada dispositivo. También se puede usar el nombre MagicDNS del dispositivo.

| Dispositivo | Nombre sugerido en Tailscale | IP Tailscale (ejemplo) |
|---|---|---|
| PC de datos (BD + storage) | `medtriaje-datos` | `100.64.0.10` |
| PC backend | `medtriaje-backend` | `100.64.0.20` |
| PC proxy | `medtriaje-proxy` | `100.64.0.30` |
| PC frontend | `medtriaje-frontend` | `100.64.0.40` |

Las IPs reales se obtienen con:

```bash
tailscale ip -4
```

En Windows PowerShell:

```powershell
tailscale ip -4
```

Usa las IPs reales de tu tailnet. No uses las IPs de ejemplo en la entrega.

## 1. Preparación de la tailnet

Lo hace una sola persona (administrador de la tailnet).

1. Crear una cuenta en https://tailscale.com/ e iniciar sesión en el panel de administración.
2. Crear la tailnet o usar la tailnet personal del equipo.
3. Invitar a los integrantes que van a iniciar sesión en cada PC, o iniciar sesión con la misma cuenta del equipo según la modalidad elegida.
4. Definir una convención de nombres para los dispositivos.
5. Después de que todas las PCs entren, aplicar las ACLs de la sección [ACLs recomendadas](#7-acls-recomendadas).

Recomendaciones:

- Activar MFA en la cuenta administradora.
- No compartir enlaces de invitación fuera del equipo.
- Aprobar solo dispositivos conocidos.
- No usar `0.0.0.0` para publicar MySQL o SFTP.

## 2. Instalación de Tailscale

### Linux (Void Linux, PC de datos)

```sh
sudo xbps-install -Sy tailscale
sudo ln -s /etc/sv/tailscaled /var/service/
sudo sv up tailscaled
sudo tailscale up
tailscale status
tailscale ip -4
```

Comprobación del servicio:

```sh
sudo sv status tailscaled
```

### Linux (CachyOS / Arch, PC backend)

```sh
sudo pacman -Syu tailscale
sudo systemctl enable --now tailscaled
sudo tailscale up
tailscale status
tailscale ip -4
```

### Windows (PC proxy y PC frontend)

1. Descargar Tailscale para Windows desde https://tailscale.com/download/windows.
2. Instalarlo y abrir la aplicación.
3. Iniciar sesión con la cuenta autorizada de la tailnet.
4. Confirmar que el dispositivo aparece conectado.
5. Obtener la IP Tailscale:

```powershell
tailscale ip -4
tailscale status
```

También se puede instalar con `winget` si está disponible:

```powershell
winget install Tailscale.Tailscale
```

## 3. Configuración por PC

### PC de datos: BD + storage (Void Linux)

Esta PC ejecuta solo MySQL y SFTP. No ejecuta backend.

#### 3.1 Levantar solo los servicios de datos

Desde el repositorio:

```sh
docker compose up -d db sftp
docker compose ps
```

No ejecutar `app` ni `app2` en esta PC.

#### 3.2 Publicar puertos solo en la IP Tailscale

Obtener la IP Tailscale de esta PC:

```sh
tailscale ip -4
```

En el archivo `.env` de esta PC, configurar:

```env
# Publicar BD y SFTP solo en la IP Tailscale de esta PC
DB_BIND_ADDRESS=100.64.0.10
DB_EXTERNAL_PORT=3306

SFTP_BIND_ADDRESS=100.64.0.10
SFTP_HOST_PORT=2222
```

Reemplaza `100.64.0.10` por la IP Tailscale real de la PC de datos.

Luego recrear los servicios para aplicar el bind:

```sh
docker compose up -d db sftp
docker compose ps
```

El resultado esperado en `docker compose ps` es:

- MySQL publicado en `100.64.0.10:3306->3306/tcp`
- SFTP publicado en `100.64.0.10:2222->22/tcp`

No debe mostrarse `0.0.0.0:3306` ni `0.0.0.0:2222`.

#### 3.3 Credenciales y datos sensibles

- Cambiar las contraseñas de ejemplo de MySQL y SFTP.
- No commitear `.env`.
- No compartir capturas con contraseñas, tokens o contenido sensible.
- Los volúmenes Docker (`db_data`, `sftp_data`) guardan datos en disco; Tailscale no cifra discos.

### PC backend: 2 instancias Laravel (CachyOS / Arch)

Esta PC ejecuta el backend y se conecta a la PC de datos por Tailscale.

#### 3.4 Configurar `.env` del backend

```env
APP_ENV=production
APP_DEBUG=false

DB_CONNECTION=mysql
DB_HOST=100.64.0.10
DB_PORT=3306
DB_DATABASE=medtriaje
DB_USERNAME=medtriaje
DB_PASSWORD=<contraseña-real>

SFTP_HOST=100.64.0.10
SFTP_PORT=2222
SFTP_USERNAME=medtriaje
SFTP_PASSWORD=<contraseña-real>
SFTP_ROOT=upload

# El proxy frontal debe estar en trusted proxies
TRUSTED_PROXIES=100.64.0.30
```

Notas:

- `DB_HOST` y `SFTP_HOST` apuntan a la IP Tailscale de la PC de datos.
- `SFTP_ROOT` debe ser `upload` porque el contenedor SFTP hace chroot en `/home/medtriaje`.
- Si el backend corre nativo (sin Docker), estas mismas variables aplican.
- Si el backend corre con Docker en esta PC, no debe levantar `db` ni `sftp` locales.

#### 3.5 Levantar backend

Según la forma de ejecución del equipo:

- Nativo: levantar dos procesos Laravel en `8080` y `8081`.
- Docker: levantar solo los servicios backend (`app` y `app2`) y asegurarse de que no dependan de un `db` local.

Ejemplo de puertos esperados:

- `0.0.0.0:8080->80` o servicio escuchando en `8080`
- `0.0.0.0:8081->80` o servicio escuchando en `8081`

Los puertos `8080/8081` deben ser accesibles solo para el proxy a través de ACLs de Tailscale.

### PC proxy: NGINX (Windows)

Esta PC recibe del frontend y balancea al backend.

#### 3.6 Configurar upstream de NGINX

En la configuración del proxy (`proxy/nginx.conf.template` o la configuración activa de NGINX), el upstream debe apuntar a la IP Tailscale del backend:

```nginx
upstream medtriaje_backend {
    server 100.64.0.20:8080 max_fails=3 fail_timeout=10s;
    server 100.64.0.20:8081 max_fails=3 fail_timeout=10s;
    keepalive 16;
}
```

Reemplaza `100.64.0.20` por la IP Tailscale real del backend.

La PC proxy debe poder llegar al backend en `8080` y `8081`. No necesita llegar a MySQL ni a SFTP.

### PC frontend: Apache/XAMPP (Windows)

Esta PC solo debe consumir el proxy.

- Configurar la URL base de la API al proxy Tailscale, por ejemplo `http://100.64.0.30` o `http://medtriaje-proxy`.
- No configurar la API apuntando directo a `100.64.0.20:8080` ni a `100.64.0.20:8081`.
- No configurar accesos a MySQL o SFTP.

## 4. Puertos y servicios

| Servicio | PC | Puerto | Quién puede acceder |
|---|---|---:|---|
| NGINX proxy | PC proxy | `80` | PC frontend |
| Laravel instancia 1 | PC backend | `8080` | PC proxy |
| Laravel instancia 2 | PC backend | `8081` | PC proxy |
| MySQL | PC de datos | `3306` | PC backend |
| SFTP | PC de datos | `2222` | PC backend |

## 5. Reglas de firewall local (opcional, recomendado)

Tailscale evita abrir puertos al router. Aun así, el firewall local de cada PC puede reforzar la segmentación.

### Linux (UFW, si se usa)

En la PC de datos, permitir solo al backend por la IP Tailscale:

```sh
sudo ufw allow from 100.64.0.20 to any port 3306 proto tcp
sudo ufw allow from 100.64.0.20 to any port 2222 proto tcp
sudo ufw deny 3306/tcp
sudo ufw deny 2222/tcp
```

En la PC backend, permitir solo al proxy:

```sh
sudo ufw allow from 100.64.0.30 to any port 8080 proto tcp
sudo ufw allow from 100.64.0.30 to any port 8081 proto tcp
```

No aplicar reglas que bloqueen Tailscale antes de validar conectividad. Ajustar IPs a las reales.

### Windows Firewall

Crear reglas de entrada permitiendo solo la IP Tailscale del origen autorizado:

- En proxy: permitir TCP `80` desde `100.64.0.40`.
- En frontend no es necesario exponer puertos al clúster; usa navegador local.

La interfaz gráfica está en Windows Defender Firewall con seguridad avanzada. También se puede usar PowerShell.

## 6. Pruebas de conectividad

### 6.1 Comprobación básica en todas las PCs

```bash
tailscale status
tailscale ip -4
tailscale ping 100.64.0.10
```

En Windows usar PowerShell con los mismos comandos.

### 6.2 Pruebas funcionales

Desde frontend:

```powershell
curl http://100.64.0.30/up
```

Debe responder el proxy/backend.

Desde proxy:

```powershell
curl http://100.64.0.20:8080/up
curl http://100.64.0.20:8081/up
```

Desde backend:

```sh
nc -vz 100.64.0.10 3306
nc -vz 100.64.0.10 2222
```

### 6.3 Pruebas de aislamiento

Estas pruebas deben fallar:

```powershell
# Frontend NO debe llegar al backend directo
Test-NetConnection 100.64.0.20 -Port 8080

# Frontend NO debe llegar a datos
Test-NetConnection 100.64.0.10 -Port 3306
Test-NetConnection 100.64.0.10 -Port 2222
```

```sh
# Backend NO debe necesitar al frontend
# Proxy NO debe llegar a datos
nc -vz 100.64.0.10 3306
nc -vz 100.64.0.10 2222
```

Si una conexión que debe estar bloqueada responde, revisar ACLs y binds.

## 7. ACLs recomendadas

Las ACLs se configuran en la consola de administración de Tailscale (Access controls). Son la forma principal de impedir que dispositivos de la tailnet se conecten entre sí fuera de la matriz permitida.

Ejemplo con tags:

```json
{
  "tagOwners": {
    "tag:frontend": ["autogroup:admin"],
    "tag:proxy":    ["autogroup:admin"],
    "tag:backend":  ["autogroup:admin"],
    "tag:datos":    ["autogroup:admin"]
  },

  "acls": [
    {
      "action": "accept",
      "src": ["tag:frontend"],
      "dst": ["tag:proxy:80"]
    },
    {
      "action": "accept",
      "src": ["tag:proxy"],
      "dst": ["tag:backend:8080", "tag:backend:8081"]
    },
    {
      "action": "accept",
      "src": ["tag:backend"],
      "dst": ["tag:datos:3306", "tag:datos:2222"]
    }
  ]
}
```

Pasos:

1. En Tailscale admin, asignar el tag correspondiente a cada dispositivo.
2. Pegar la política ACL.
3. Guardar.
4. Repetir las pruebas de aislamiento.

Si no se usan tags, se pueden usar correos o grupos, pero los tags son más claros para servidores.

## 8. Prueba de confidencialidad

Tailscale cifra el tráfico entre nodos con WireGuard. Para demostrarlo:

1. En la PC de datos, capturar tráfico en la interfaz física (WiFi/Ethernet):

```sh
sudo tcpdump -ni wlan0 udp
```

2. Generar tráfico real entre backend y datos (consulta MySQL o transferencia SFTP).
3. Verificar que no se vean consultas SQL ni contenido de archivos en texto legible.
4. Opcional: capturar en `tailscale0` para observar el tráfico ya descifrado localmente.

```sh
sudo tcpdump -ni tailscale0 port 3306 -A
```

La captura en `tailscale0` sirve solo como contraste local. La evidencia de confidencialidad en red es la captura sobre la interfaz física.

## 9. Problemas comunes

- **No conecta a MySQL/SFTP desde backend**: revisar que `db` y `sftp` estén publicados en la IP Tailscale de la PC de datos, no en `127.0.0.1`.
- **Conecta desde cualquier red local**: el bind está en `0.0.0.0`; cambiar a la IP Tailscale.
- **El frontend llega al backend directo**: faltan ACLs o el frontend apunta a la IP del backend.
- **SFTP falla con "Unable to write file"**: revisar `SFTP_ROOT=upload` y permisos del volumen.
- **Funciona por IP pero no por nombre**: revisar MagicDNS en Tailscale.
- **Una PC no ve a otra**: revisar `tailscale status`, que ambas estén en la misma tailnet y autenticadas.
- **Se pierde conectividad**: confirmar que `tailscaled` esté activo (`sv status tailscaled` en Void, `systemctl status tailscaled` en Arch/CachyOS).

## 10. Checklist de demo

- [ ] Las 4 PCs están conectadas a la misma tailnet.
- [ ] Cada PC tiene IP Tailscale identificada.
- [ ] La PC de datos levanta solo `db` y `sftp`.
- [ ] MySQL y SFTP publican solo en la IP Tailscale de la PC de datos.
- [ ] El backend apunta a la IP Tailscale de la PC de datos.
- [ ] El proxy apunta a la IP Tailscale del backend.
- [ ] El frontend apunta al proxy.
- [ ] Las ACLs bloquean accesos fuera de la matriz.
- [ ] La prueba funcional pasa.
- [ ] La prueba de aislamiento falla donde debe fallar.
- [ ] No hay secretos en capturas ni commits.
