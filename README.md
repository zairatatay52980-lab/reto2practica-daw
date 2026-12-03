# Reto 2: De localhost a producción en la nube

Despliegue de una pila Apache + PHP + MySQL + phpMyAdmin con Docker Compose.

**Autora:** Zaira
**Módulo:** Despliegue de Aplicaciones Web (CFGS DAW)

---

## Fase 1: Investigación de arquitecturas Cloud

### 1. Por qué no sirven Netlify, Vercel ni GitHub Pages

Estas plataformas están pensadas para aplicaciones **estáticas o Jamstack**: HTML, CSS y JavaScript ya generados, que se sirven desde una CDN. Si hay lógica de servidor, se ejecuta como **funciones serverless**, que son efímeras y sin estado.

No permiten desplegar nuestro `docker-compose.yml` por tres motivos:

- **No ejecutan contenedores propios.** No hay un Docker Engine donde lanzar Apache, PHP o MySQL como procesos permanentes.
- **No soportan PHP tradicional** con un servidor Apache siempre encendido.
- **No ofrecen persistencia en disco.** Una base de datos MySQL necesita un proceso continuo y un volumen donde guardar los datos, y el sistema de archivos de una función serverless se borra entre ejecuciones.

### 2. Comparativa de escenarios viables

| Criterio | IaaS privado (OpenNebula) | IaaS público (AWS EC2 / DigitalOcean) | PaaS contenedores (Railway / Render / Coolify) |
|---|---|---|---|
| Control | Total sobre la VM (Sunstone) | Total sobre la instancia | Bajo: la plataforma abstrae el SO |
| Docker Compose | Nativo tras instalar Docker | Nativo tras instalar Docker | Limitado o por servicios sueltos (nativo en Coolify) |
| Persistencia MySQL | Volúmenes Docker en el disco de la VM | Volúmenes Docker o discos EBS | Volúmenes gestionados, a menudo de pago |
| Publicación | IP privada + proxy inverso o mapeo de puertos | IP pública elástica + Security Groups | Subdominio HTTPS automático |
| Coste | Sin coste, recursos del centro | Capa gratuita limitada, suele pedir tarjeta | Plan gratuito muy limitado o pago por uso |

**Elección: OpenNebula.** Cumple todos los requisitos técnicos (Compose nativo, volúmenes persistentes, control total), no tiene coste y ya está disponible en el centro. Además, enseña los mismos conceptos que un IaaS público.

### 3. Cuestiones clave

**Equivalencia IaaS.** Lanzar una VM en OpenNebula y una instancia EC2 es el mismo proceso: se elige una **plantilla** (equivale a la AMI), se asigna una **red virtual** (equivale a la VPC y subred), se inyecta la **clave SSH** mediante contexto (equivale al key pair) y se fijan los recursos (equivale al tipo de instancia). En ambos casos se obtiene una máquina virtual con control total sobre el sistema operativo.

**Proxy inverso.** Cuando varios equipos comparten una única IP pública, el puerto 80/443 solo puede atenderlo un proceso. Un **proxy inverso** (Nginx Proxy Manager, Caddy) escucha ahí y, según el nombre de dominio de la petición (cabecera `Host`), la reenvía a la VM o contenedor correcto. Sin él habría que dar un puerto distinto a cada equipo, como hacemos con el 8090. Además centraliza el HTTPS.

**Seguridad de phpMyAdmin.** Dejarlo expuesto con credenciales por defecto permite ataques de **fuerza bruta** y de **diccionario**, y el acceso total a la base de datos (robo, modificación o borrado de datos). Los bots escanean continuamente Internet buscando `/phpmyadmin`, y además tiene un historial de vulnerabilidades. Lo mitigamos con:

- Publicarlo solo en `127.0.0.1:8081`, de modo que no es accesible desde fuera.
- Acceder mediante **túnel SSH**.
- Contraseñas fuertes en `.env`, que no se sube a Git.
- Un usuario de aplicación (`appuser`) con permisos limitados, sin usar `root`.