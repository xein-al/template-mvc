<?php

class HomeController
{
    public function index(): void
    {
        $title = 'Home';
        $this->view('home.index', compact('title'));
    }

    public function about(): void
    {
        $title = 'About';
        $this->view('home.about', compact('title'));
    }

    // --- Helper methods (copy ke controller lain yang butuh) ---

    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $file = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($file)) {
            http_response_code(500);
            echo "View [{$view}] not found.";
            return;
        }
        require $file;
    }

    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
