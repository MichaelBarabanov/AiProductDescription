<?php declare(strict_types=1);

namespace Micha\AiProductDescription\Controller;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route(defaults: ['_routeScope' => ['api']])]
class AiDescriptionController extends AbstractController
{
    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    #[Route(
        path: '/api/micha-ai/generate-description',
        name: 'api.action.micha.ai.generate.description',
        methods: ['POST']
    )]
    public function generate(Request $request, Context $context): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['success' => false, 'error' => 'Ungültige JSON-Daten.'], 400);
        }

        $provider         = in_array($data['provider'] ?? '', ['openai', 'claude'], true) ? $data['provider'] : 'claude';
        $productName      = trim((string) ($data['productName'] ?? ''));
        $shortDescription = trim((string) ($data['shortDescription'] ?? ''));
        $categories       = array_values(array_filter(array_map('trim', (array) ($data['categories'] ?? []))));
        $additionalCtx    = trim((string) ($data['additionalContext'] ?? ''));
        $language         = in_array($data['language'] ?? '', ['de', 'en'], true) ? $data['language'] : 'de';
        $tone             = in_array($data['tone'] ?? '', ['professional', 'casual', 'seo'], true) ? $data['tone'] : 'professional';

        if ($productName === '') {
            return new JsonResponse(['success' => false, 'error' => 'Produktname ist erforderlich.'], 400);
        }

        $userPrompt   = $this->buildUserPrompt($productName, $shortDescription, $categories, $additionalCtx, $language);
        $systemPrompt = $this->buildSystemPrompt($language, $tone);

        return match ($provider) {
            'claude' => $this->generateWithClaude($systemPrompt, $userPrompt),
            default  => $this->generateWithOpenAi($systemPrompt, $userPrompt),
        };
    }

    private function generateWithClaude(string $systemPrompt, string $userPrompt): JsonResponse
    {
        $apiKey = $this->systemConfigService->getString('MichaAiProductDescription.config.claudeApiKey');

        if (empty($apiKey)) {
            return new JsonResponse([
                'success' => false,
                'error'   => 'Claude API Key nicht konfiguriert. Bitte in den Plugin-Einstellungen hinterlegen.',
            ], 400);
        }

        try {
            $response = $this->httpClient->request('POST', 'https://api.anthropic.com/v1/messages', [
                'headers' => [
                    'x-api-key'         => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'Content-Type'      => 'application/json',
                ],
                'json' => [
                    'model'      => 'claude-haiku-4-5-20251001',
                    'max_tokens' => 800,
                    'system'     => $systemPrompt,
                    'messages'   => [
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ],
                'timeout' => 30,
            ]);

            // toArray(false) avoids throwing on 4xx/5xx so the actual API error message can be read below
            $body = $response->toArray(false);

            if ($response->getStatusCode() !== 200) {
                $apiError = $body['error']['message'] ?? 'Unbekannter API-Fehler';

                return new JsonResponse(['success' => false, 'error' => 'Claude API Fehler: ' . $apiError], 502);
            }

            $text = trim($body['content'][0]['text'] ?? '');

            if ($text === '') {
                return new JsonResponse(['success' => false, 'error' => 'Claude hat keinen Text zurückgegeben.'], 500);
            }

            return new JsonResponse(['success' => true, 'description' => $text]);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'success' => false,
                'error'   => 'Netzwerkfehler bei der Claude API: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function generateWithOpenAi(string $systemPrompt, string $userPrompt): JsonResponse
    {
        $apiKey = $this->systemConfigService->getString('MichaAiProductDescription.config.openAiApiKey');

        if (empty($apiKey)) {
            return new JsonResponse([
                'success' => false,
                'error'   => 'OpenAI API Key nicht konfiguriert. Bitte in den Plugin-Einstellungen hinterlegen.',
            ], 400);
        }

        try {
            $response = $this->httpClient->request('POST', 'https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'model'       => 'gpt-4o-mini',
                    'messages'    => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user',   'content' => $userPrompt],
                    ],
                    'max_tokens'  => 800,
                    'temperature' => 0.7,
                ],
                'timeout' => 30,
            ]);

            // toArray(false) avoids throwing on 4xx/5xx so the actual API error message can be read below
            $body = $response->toArray(false);

            if ($response->getStatusCode() !== 200) {
                $apiError = $body['error']['message'] ?? 'Unbekannter API-Fehler';

                return new JsonResponse(['success' => false, 'error' => 'OpenAI API Fehler: ' . $apiError], 502);
            }

            $text = trim($body['choices'][0]['message']['content'] ?? '');

            if ($text === '') {
                return new JsonResponse(['success' => false, 'error' => 'OpenAI hat keinen Text zurückgegeben.'], 500);
            }

            return new JsonResponse(['success' => true, 'description' => $text]);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'success' => false,
                'error'   => 'Netzwerkfehler bei der OpenAI API: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @param string[] $categories
     */
    private function buildUserPrompt(
        string $productName,
        string $shortDescription,
        array $categories,
        string $additionalCtx,
        string $language,
    ): string {
        $isGerman = $language === 'de';

        $lines = [($isGerman ? 'Produktname' : 'Product Name') . ': ' . $productName];

        if ($shortDescription !== '') {
            $lines[] = ($isGerman ? 'Kurzbeschreibung' : 'Short Description') . ': ' . $shortDescription;
        }
        if ($categories !== []) {
            $lines[] = ($isGerman ? 'Kategorien' : 'Categories') . ': ' . implode(', ', $categories);
        }
        if ($additionalCtx !== '') {
            $lines[] = ($isGerman ? 'Zusätzliche Hinweise' : 'Additional Context') . ': ' . $additionalCtx;
        }

        return implode("\n", $lines);
    }

    private function buildSystemPrompt(string $language, string $tone): string
    {
        $toneMap = [
            'professional' => ['de' => 'professionell und sachlich',            'en' => 'professional and factual'],
            'casual'       => ['de' => 'locker, freundlich und nahbar',          'en' => 'casual, friendly and approachable'],
            'seo'          => ['de' => 'SEO-optimiert mit relevanten Keywords',  'en' => 'SEO-optimized with relevant keywords'],
        ];

        $toneDesc = $toneMap[$tone][$language] ?? $toneMap['professional'][$language];

        if ($language === 'de') {
            return "Du bist ein erfahrener E-Commerce-Texter. Schreibe eine überzeugende Produktbeschreibung auf Deutsch.\n"
                . "Schreibstil: {$toneDesc}\n"
                . "Format: Reiner Fließtext ohne Überschriften, ca. 100-200 Wörter.\n"
                . "Antworte NUR mit der fertigen Beschreibung - kein Kommentar, keine Einleitung.";
        }

        return "You are an experienced e-commerce copywriter. Write a compelling product description in English.\n"
            . "Writing style: {$toneDesc}\n"
            . "Format: Plain flowing text without headings, approximately 100-200 words.\n"
            . "Reply with ONLY the finished description - no commentary, no introduction.";
    }
}
