# Template MVC PHP Native

Template MVC sederhana menggunakan PHP murni (tanpa framework), MySQL, HTML, CSS, dan JavaScript.

---

## Struktur Folder

```
mvc/
├── config/
│   └── database.php              ← Koneksi MySQL (PDO)
├── controllers/
│   └── HomeController.php        ← Controller + helper methods
├── models/
│   └── User.php                  ← Contoh model CRUD
├── public/                       ← Document root (arahkan web server ke sini)
│   ├── .htaccess                 ← URL rewrite Apache
│   ├── index.php                 ← Front controller + router
│   └── assets/
│       ├── css/style.css         ← Stylesheet utama
│       └── js/app.js             ← JavaScript utama
└── views/
    ├── layouts/main.php          ← Layout/template HTML utama
    ├── home/
    │   ├── index.php             ← Halaman Home
    │   └── about.php             ← Halaman About
    └── errors/404.php            ← Halaman 404
```

---

## Alur Request (Bagaimana MVC Ini Bekerja)

```
Browser request (GET /about)
        │
        ▼
  public/.htaccess
  Semua request yang bukan file/folder diarahkan ke index.php
        │
        ▼
  public/index.php (Front Controller + Router)
  1. Tangkap URI dan HTTP method
  2. Cocokkan dengan array $routes
  3. Kalau cocok → load controller → panggil method
  4. Kalau tidak cocok → tampilkan 404
        │
        ▼
  controllers/HomeController.php
  Method about() dipanggil → siapkan data → panggil $this->view()
        │
        ▼
  views/home/about.php
  Render HTML → masukkan ke layouts/main.php sebagai $content
        │
        ▼
  Browser menerima HTML lengkap
```

---

## Penjelasan Tiap File

### 1. `public/index.php` — Front Controller + Router

```php
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/config/database.php';
```
- `BASE_PATH` = path ke root project (satu level di atas `public/`)
- Load koneksi database supaya tersedia di mana-mana

```php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($uri !== '/') $uri = rtrim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];
```
- `parse_url()` ambil path dari URL (buang query string `?key=value`)
- `rtrim()` hapus trailing slash (`/about/` jadi `/about`), kecuali root `/`
- `$_SERVER['REQUEST_METHOD']` = `GET`, `POST`, dll.

```php
$routes = [
    'GET' => [
        '/'      => ['HomeController', 'index'],
        '/about' => ['HomeController', 'about'],
    ],
    'POST' => [],
];
```
- Array route: key = URI, value = `[NamaController, namaMethod]`
- Tambah route baru tinggal tambah baris di sini

```php
$route = $routes[$method][$uri] ?? null;
```
- `??` = null coalescing — kalau route tidak ditemukan, `$route` = `null`

```php
if (!$route) {
    http_response_code(404);
    require BASE_PATH . '/views/errors/404.php';
    exit;
}

[$controllerName, $action] = $route;
require BASE_PATH . "/controllers/{$controllerName}.php";

$controller = new $controllerName();
$controller->$action();
```
- Kalau route tidak ada → kirim 404
- Kalau ada → load file controller → buat instance → panggil method-nya

---

### 2. `public/.htaccess` — URL Rewrite

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

| Baris | Arti |
|---|---|
| `RewriteEngine On` | Aktifkan mod_rewrite |
| `RewriteCond %{REQUEST_FILENAME} !-f` | Kalau bukan file yang ada (misal `.css`, `.js`) |
| `RewriteCond %{REQUEST_FILENAME} !-d` | Kalau bukan direktori yang ada |
| `RewriteRule ^(.*)$ index.php` | Arahkan semuanya ke `index.php` |
| `[QSA,L]` | QSA = query string tetap ikut, L = rule terakhir |

Jadi file statis (`assets/css/style.css`) tetap bisa diakses langsung, tapi URL seperti `/about` diarahkan ke router.

---

### 3. `controllers/HomeController.php` — Controller

```php
class HomeController
{
    public function index(): void
    {
        $title = 'Home';
        $this->view('home.index', compact('title'));
    }
```
- Tiap method publik = satu halaman/aksi
- `compact('title')` = shorthand untuk `['title' => $title]`
- `$this->view('home.index', ...)` = render `views/home/index.php`

#### Helper Methods

```php
protected function view(string $view, array $data = []): void
{
    extract($data);
    $file = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
    require $file;
}
```
- `extract($data)` = ubah array `['title' => 'Home']` jadi variabel `$title = 'Home'`
- Dot notation: `'home.index'` → `views/home/index.php`

```php
protected function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}
```
- Redirect browser ke URL lain (misal setelah form submit)

```php
protected function json(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
```
- Kirim response JSON (untuk API endpoint)

---

### 4. `models/User.php` — Model

```php
class User
{
    private PDO $db;
    private string $table = 'users';

    public function __construct()
    {
        $this->db = db();   // ambil koneksi dari config/database.php
    }
```
- Tiap model = satu tabel
- `db()` memanggil fungsi global yang return singleton PDO

#### CRUD Methods

```php
// Ambil semua data
$user->all();                              // SELECT * FROM users

// Cari berdasarkan ID
$user->find(1);                            // SELECT * FROM users WHERE id = 1

// Insert data baru
$user->create([                            // INSERT INTO users (name, email) VALUES (?, ?)
    'name'  => 'Budi',
    'email' => 'budi@mail.com'
]);

// Update data
$user->update(1, ['name' => 'Budi S.']);   // UPDATE users SET name = ? WHERE id = 1

// Hapus data
$user->delete(1);                          // DELETE FROM users WHERE id = 1
```

Semua query pakai **prepared statement** (`?` placeholder) untuk mencegah SQL injection.

---

### 5. `config/database.php` — Koneksi Database

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'mvc_app');
define('DB_USER', 'root');
define('DB_PASS', '');
```
- Ganti sesuai setup MySQL kamu

```php
function db(): PDO
{
    static $pdo = null;     // singleton — koneksi cuma dibuat sekali
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw exception kalau error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // return array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                   // pakai real prepared statement
        ]);
    }
    return $pdo;
}
```

| Option | Arti |
|---|---|
| `ERRMODE_EXCEPTION` | Error database langsung throw exception, bukan diam-diam gagal |
| `FETCH_ASSOC` | Hasil query berupa `['kolom' => 'nilai']`, bukan index numerik |
| `EMULATE_PREPARES = false` | Pakai prepared statement asli dari MySQL (lebih aman) |

---

### 6. `views/layouts/main.php` — Layout HTML

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'MVC App') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <nav>
        <div class="container">
            <a href="/">Home</a>
            <a href="/about">About</a>
        </div>
    </nav>

    <main class="container">
        <?= $content ?? '' ?>
    </main>

    <script src="/assets/js/app.js"></script>
</body>
</html>
```

- `<?= ... ?>` = shorthand `<?php echo ... ?>`
- `htmlspecialchars()` = escape karakter HTML (mencegah XSS)
- `$content` diisi dari view child via `ob_start()` / `ob_get_clean()`

---

### 7. `views/home/index.php` — View Child

```php
<?php ob_start(); ?>

<h1>Welcome</h1>
<p>Template MVC PHP Native. Siap dipakai.</p>

<?php $content = ob_get_clean(); ?>
<?php require BASE_PATH . '/views/layouts/main.php'; ?>
```

| Fungsi | Arti |
|---|---|
| `ob_start()` | Mulai menampung output (tidak langsung dikirim ke browser) |
| `ob_get_clean()` | Ambil output yang ditampung sebagai string, lalu bersihkan buffer |

Alurnya:
1. `ob_start()` — mulai tangkap HTML
2. HTML di antara ditulis ke buffer
3. `ob_get_clean()` — simpan ke `$content`
4. `require layouts/main.php` — layout menerima `$content` dan render halaman lengkap

---

### 8. `public/assets/css/style.css` — Stylesheet

```css
*,
*::before,
*::after {
  box-sizing: border-box;    /* padding & border masuk ke dalam width */
  margin: 0;                 /* reset margin bawaan browser */
  padding: 0;                /* reset padding bawaan browser */
}
```
- **CSS Reset** — menghapus style default browser supaya konsisten

```css
body {
  font-family: system-ui, -apple-system, sans-serif;
  line-height: 1.6;
  color: #1a1a1a;
  background: #f5f5f5;
}
```
| Property | Arti |
|---|---|
| `system-ui` | Pakai font sistem (Segoe UI di Windows, San Francisco di Mac) |
| `line-height: 1.6` | Jarak antar baris = 1.6x tinggi font (nyaman dibaca) |
| `color: #1a1a1a` | Warna teks hampir hitam |
| `background: #f5f5f5` | Latar belakang abu-abu terang |

```css
.container {
  max-width: 960px;          /* lebar maksimal konten */
  margin: 0 auto;            /* center secara horizontal */
  padding: 0 1rem;           /* jarak kiri-kanan 16px */
}
```
- Class `.container` untuk membungkus konten supaya tidak terlalu lebar

```css
nav {
  background: #1a1a1a;       /* background gelap */
  padding: 1rem 0;           /* padding atas-bawah 16px */
}

nav a {
  color: #fff;               /* teks putih */
  text-decoration: none;     /* hilangkan garis bawah */
  margin-right: 1.5rem;      /* jarak antar link */
  font-weight: 500;          /* semi-bold */
}

nav a:hover {
  color: #ccc;               /* abu-abu terang saat hover */
}
```
- Navbar simple: background gelap, link putih, hover jadi abu

```css
main {
  padding: 2rem 0;           /* jarak atas-bawah konten utama */
}

h1 {
  margin-bottom: 1rem;       /* jarak bawah heading */
}
```

---

### 9. `public/assets/js/app.js` — JavaScript

```js
document.addEventListener('DOMContentLoaded', () => {
  console.log('MVC Template ready.');
});
```

| Syntax | Arti |
|---|---|
| `document.addEventListener('DOMContentLoaded', ...)` | Jalankan kode setelah HTML selesai di-parse (DOM ready) |
| `() => { }` | Arrow function (ES6) |
| `console.log()` | Tulis pesan ke browser DevTools console |

Taruh kode JavaScript kamu di dalam callback ini supaya semua elemen HTML sudah tersedia saat kode jalan.

---

## Quick Start

```bash
# 1. Buat database
mysql -u root -e "CREATE DATABASE mvc_app"

# 2. Edit config/database.php kalau credential beda

# 3. Jalankan PHP built-in server
php -S localhost:8000 -t public

# 4. Buka browser → http://localhost:8000
```

## Cara Tambah Halaman Baru

**Contoh: halaman `/contact`**

**1. Tambah route** di `public/index.php`:
```php
$routes = [
    'GET' => [
        '/'        => ['HomeController', 'index'],
        '/about'   => ['HomeController', 'about'],
        '/contact' => ['ContactController', 'index'],  // ← tambah ini
    ],
];
```

**2. Buat controller** `controllers/ContactController.php`:
```php
<?php

class ContactController
{
    public function index(): void
    {
        $title = 'Contact';
        $this->view('contact.index', compact('title'));
    }

    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $file = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        require $file;
    }
}
```

**3. Buat view** `views/contact/index.php`:
```php
<?php ob_start(); ?>

<h1>Contact</h1>
<p>Hubungi kami di email@contoh.com</p>

<?php $content = ob_get_clean(); ?>
<?php require BASE_PATH . '/views/layouts/main.php'; ?>
```

## Cara Pakai Model

```php
// Di controller, load & gunakan model:
require BASE_PATH . '/models/User.php';

$user = new User();
$users = $user->all();
$this->json($users);
```
