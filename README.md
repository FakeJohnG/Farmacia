# MediPTY Farmacia

Aplicación web de comercio electrónico para la farmacia MediPTY. Permite a los visitantes consultar el catálogo de medicamentos, a los clientes registrados gestionar su perfil y sus compras, y al farmacéutico (administrador) gestionar el catálogo, los pedidos y los avisos.

Proyecto semestral de **Ingeniería Web** (Universidad Tecnológica de Panamá). Desarrollado con **PHP** y **MySQL**, HTML5 y CSS3

---

## 1. Requisitos

| Componente | Versión |
|---|---|
| XAMPP (Apache + PHP + MySQL) | Probado con Apache 2.4.58 y PHP 8.2.12 |
| PHP | 8.0 o superior, con las extensiones `mysqli` y `mbstring` (vienen activadas en XAMPP) |
| Navegador | Chrome, Edge o Firefox actualizados, con **cookies habilitadas** (el tema claro/oscuro se guarda en una cookie) |



---

## 2. Instalación

1. **Instalar XAMPP** desde <https://www.apachefriends.org> y abrir su Panel de Control.
2. **Iniciar los módulos `Apache` y `MySQL`** con el botón *Start*. Ambos deben quedar en verde.
3. **Copiar el proyecto.** Descomprimir el zip y colocar la carpeta `Projecto_final_web` dentro de `htdocs`, de modo que quede:

   ```
   C:\xampp\htdocs\Projecto_final_web\Farmacia\
   ```

   El nombre de la carpeta debe ser exactamente ese (con "c" en *Projecto*), o hay que cambiar la ruta base (ver sección 3).
4. **Crear la base de datos.**
   1. Abrir <http://localhost/phpmyadmin>.
   2. Ir a la pestaña **Importar**.
   3. Seleccionar `database/medipty.sql` y pulsar **Importar**. El script crea la base `medipty` con sus 6 tablas: `usuarios`, `categorias`, `medicamentos`, `pedidos`, `detalle_pedidos` y `avisos`. Adicional se creara un usuario Admin y Cliente por defecto.
   

---

## 3. Configuración

### Conexión a la base de datos
Se define en `Farmacia/Funciones/conexion.php`:

| Variable | Valor por defecto (XAMPP) |
|---|---|
| `$servidor` | `localhost` |
| `$usuario` | `root` |
| `$contrasena` | *(vacía)* |
| `$baseDatos` | `medipty` |

Si tu MySQL tiene contraseña u otro usuario, edita esos valores. Se incluye `Farmacia/Funciones/conexion.example.php` como plantilla sin credenciales personales: si `conexion.php` no existe, cópialo con ese nombre y ajústalo.

### Ruta base del sitio
Las rutas del sitio parten de `/Projecto_final_web/Farmacia`. Está definida en la constante `BASE_URL` de `Farmacia/include/header.php` y `Farmacia/include/footer.php`, y aparece escrita directamente en las páginas `index.php`, `home.php` y `perfil.php`. Si colocas el proyecto en otra carpeta, busca `/Projecto_final_web/Farmacia` en todo el proyecto y reemplázalo por tu ruta.

### Puerto de Apache
Si Apache usa un puerto distinto de 80 (por ejemplo 8080), agrega el puerto en las direcciones: `http://localhost:8080/Projecto_final_web/Farmacia/home.php`.

---

## 4. Ejecución

1. Con Apache y MySQL en marcha, abrir en el navegador:

   - Inicio: <http://localhost/Projecto_final_web/Farmacia/lading_page.php>
   - Inicio de sesión: <http://localhost/Projecto_final_web/Farmacia/index.php>

2. Iniciar sesión con una de las **cuentas de demostración**:

   | Rol | Correo | Contraseña 
   |---|---|---|
   | Administrador (farmacéutico) | `admin@medipty.com` | `admin123` |
   | Usuario (cliente) | `cliente@medipty.com` | `Cliente123*` | 

   También se puede crear una cuenta de cliente desde el enlace **Registrarse** de la pantalla de inicio de sesión. Todo registro público entra con el rol *Usuario*; las cuentas de administrador solo se crean directamente en la base de datos.

3. El menú **Tema** del encabezado permite cambiar entre modo claro y oscuro. La elección se guarda 7 días en la cookie `tema`, y el botón **Restablecer tema** de la página de perfil la borra.

---

## 5. Estructura del proyecto

```
Projecto_final_web/
├── README.md
├── database/
│ └── db_setup.sql                Estructura de la base de datos
│
├── index.php                     Inicio de sesión
├── home.php                      Página de inicio
├── perfil.php                    Perfil del usuario
├── admin/                        Modulo del administrador
├── Funciones/                    Lógica: conexión, login, logout, tema
├── include/                      Encabezado y pie de página compartidos
└── assests/css/                  Hojas de estilo
```

---

