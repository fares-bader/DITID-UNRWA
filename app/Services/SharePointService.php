<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SharePointService
{
    private ?string $tenantId;

    private ?string $clientId;

    private ?string $clientSecret;

    private ?string $siteId;

    private ?string $driveId;

    public function __construct()
    {
        $settings = Setting::getSettings();
        
        $this->tenantId = $settings?->sharepoint_tenant_id;
        $this->clientId = $settings?->sharepoint_client_id;
        $this->clientSecret = $settings?->sharepoint_client_secret ? Crypt::decrypt($settings->sharepoint_client_secret) : null;
        $this->siteId = $settings?->sharepoint_site_id;
        $this->driveId = $settings?->sharepoint_drive_id;

    }

    public function isConfigured(): bool
    {
        return filled($this->tenantId) && filled($this->clientId) && filled($this->clientSecret)
            && filled($this->siteId) && filled($this->driveId);
    }

    private function getAccessToken(): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('SharePoint is not configured.');
        }

        $response = Http::asForm()->connectTimeout(5)->timeout(10)->post("https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token", [
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'scope'         => 'https://graph.microsoft.com/.default',
            'grant_type'    => 'client_credentials'
        ]);

        $token = $response->json('access_token');
        if ($response->successful() && is_string($token) && filled($token)) {
            return $token;
        }

        throw new RuntimeException('SharePoint authentication failed. HTTP '.$response->status());
    }

    public function uploadFile(string $fileContent, string $fileName, string $mimeType): string
    {
        $token = $this->getAccessToken();

        // الرفع إلى مجلد باسم UNRWA_Signed_Notes داخل SharePoint
        $url = "https://graph.microsoft.com/v1.0/sites/{$this->siteId}/drives/{$this->driveId}/root:/UNRWA_Signed_Notes/{$fileName}:/content";

        $response = Http::withToken($token)
            ->connectTimeout(5)->timeout(20)
            ->withBody($fileContent, $mimeType)
            ->put($url);

        $id = $response->json('id');
        if ($response->successful() && is_string($id) && filled($id)) {
            return $id;
        }

        throw new RuntimeException('SharePoint upload failed. HTTP '.$response->status());
    }

    /** @return array{content: string, type: string} */
    public function downloadFile(string $fileId): array
    {
        $token = $this->getAccessToken();

        $url = "https://graph.microsoft.com/v1.0/sites/{$this->siteId}/drives/{$this->driveId}/items/".rawurlencode($fileId).'/content';

        $response = Http::withToken($token)->connectTimeout(5)->timeout(20)->get($url);

        if ($response->successful()) {
            return [
                'content' => $response->body(),
                'type' => $response->header('Content-Type')
            ];
        }

        throw new RuntimeException('SharePoint download failed. HTTP '.$response->status());
    }
}
