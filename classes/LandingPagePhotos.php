<?php

class LandingPagePhotos
{
    private $filePath;

    public function __construct()
    {
        $this->filePath = __DIR__ . "/../config/landing-page-photos.json";
    }

    public function getPhotos(): array
    {
        $defaults = $this->getDefaults();

        if (!is_file($this->filePath)) {
            return $defaults;
        }

        $content = file_get_contents($this->filePath);
        $saved = json_decode($content ?: "", true);

        if (!is_array($saved)) {
            return $defaults;
        }

        return [
            "hero_background" => $this->validPath(
                $saved["hero_background"] ?? null,
                $defaults["hero_background"],
            ),
            "health_center_photo" => $this->validPath(
                $saved["health_center_photo"] ?? null,
                $defaults["health_center_photo"],
            ),
            "projects_banner" => $this->validPath(
                $saved["projects_banner"] ?? null,
                $defaults["projects_banner"],
            ),
            "project_gallery" => $this->validGallery(
                $saved["project_gallery"] ?? null,
                $defaults["project_gallery"],
            ),
        ];
    }

    public function savePhotos(array $photos): void
    {
        $json = json_encode($photos, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException("Unable to prepare landing page photo settings.");
        }

        if (file_put_contents($this->filePath, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException("Unable to save landing page photo settings.");
        }
    }

    private function getDefaults(): array
    {
        return [
            "hero_background" => "/iBHIMS/Assets/src/bg.jpg",
            "health_center_photo" => "/iBHIMS/Assets/src/magtanggol.jpg",
            "projects_banner" => "/iBHIMS/Assets/src/background.png",
            "project_gallery" => [
                ["id" => "project1", "path" => "/iBHIMS/Assets/src/project1.jpg"],
                ["id" => "project2", "path" => "/iBHIMS/Assets/src/project2.jpg"],
                ["id" => "project3", "path" => "/iBHIMS/Assets/src/project3.jpg"],
                ["id" => "project4", "path" => "/iBHIMS/Assets/src/project4.jpg"],
            ],
        ];
    }

    private function validPath($path, string $fallback): string
    {
        if (!is_string($path) || trim($path) === "") {
            return $fallback;
        }

        return $path;
    }

    private function validGallery($gallery, array $fallback): array
    {
        if (!is_array($gallery)) {
            return $fallback;
        }

        $valid = [];
        foreach ($gallery as $photo) {
            if (!is_array($photo)) {
                continue;
            }

            $id = preg_replace("/[^a-zA-Z0-9_-]/", "", (string) ($photo["id"] ?? ""));
            $path = trim((string) ($photo["path"] ?? ""));

            if ($id !== "" && $path !== "") {
                $valid[] = ["id" => $id, "path" => $path];
            }
        }

        return $valid ?: $fallback;
    }
}
