<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\SettingRepository;

/** Every setting, for admin.settings. Values are checked by type before anything is saved. */
final class SettingsService
{
    public const LOGIN_CAPTION_TITLE = 'Learn. Collaborate. Innovate. Grow.';
    public const LOGIN_CAPTION_TEXT = 'The BSIT student organization of the PUP Open University System.';

    // key => label, type, help, and the allowed range for numbers.
    public const FIELDS = [
        'Organization' => [
            'org.full_name' => ['label' => 'Organization name', 'type' => 'text', 'help' => 'Shown in the footer of every email.'],
            'org.contact_email' => ['label' => 'Contact email', 'type' => 'email', 'help' => 'Shown in every email. Public pages and error pages use ORG_CONTACT_EMAIL in .env, so keep the two the same.'],
            'org.facebook_url' => ['label' => 'Facebook page', 'type' => 'url', 'help' => 'Optional. A full web address.'],
            'org.mission' => ['label' => 'Mission', 'type' => 'textarea', 'help' => 'One commitment per line.'],
            'org.vision' => ['label' => 'Vision', 'type' => 'textarea'],
            'org.objectives' => ['label' => 'Objectives', 'type' => 'textarea', 'help' => 'One objective per line.'],
        ],
        'Email header' => [
            'email.banner' => ['label' => 'Banner', 'type' => 'image', 'remove' => 'Remove this banner and use a text header', 'help' => 'JPG or PNG, a wide banner such as 1600 x 400 pixels. Shown at the top of every email AGILE sends. Leave empty for a text header.'],
        ],
        'Email signature' => [
            'email.signatory_name' => ['label' => 'Name', 'type' => 'text'],
            'email.signatory_position' => ['label' => 'Position', 'type' => 'text'],
            'email.signatory_committee' => ['label' => 'Committee', 'type' => 'text'],
        ],
        'System' => [
            'upload.max_mb' => ['label' => 'Upload limit in MB', 'type' => 'int', 'min' => 1, 'max' => 20, 'help' => 'For each file. php.ini must allow this size too.'],
            'session.idle_minutes' => ['label' => 'Session timeout in minutes', 'type' => 'int', 'min' => 5, 'max' => 480, 'help' => 'People are logged out after this long with no activity.'],
            'eligibility.grace_days' => ['label' => 'Grace days for new terms', 'type' => 'int', 'min' => 0, 'max' => 60, 'help' => 'Extra days after a screening deadline before pending officers are flagged.'],
            'welfare.guest_submission' => ['label' => 'Guests can submit welfare concerns', 'type' => 'bool', 'help' => 'On by default. When off, Ask for Help sends people to log in.'],
        ],
        'Landing page' => [
            'landing.headline' => ['label' => 'Headline', 'type' => 'text', 'default' => LandingService::DEFAULT_HEADLINE],
            'landing.subheadline' => ['label' => 'Sub-headline', 'type' => 'text', 'default' => LandingService::DEFAULT_SUBHEADLINE],
            'landing.taglines' => ['label' => 'Taglines', 'type' => 'taglines', 'default' => LandingService::DEFAULT_TAGLINES, 'help' => 'Separate them with commas. They show as one small line under the headline.'],
            'landing.hero_image' => ['label' => 'Hero image', 'type' => 'image', 'remove' => 'Remove this image and show the AGILE logo', 'help' => 'JPG or PNG. Shown in a circle in place of the AGILE logo. Leave empty to keep the logo.'],
            'landing.hero_photo_1' => ['label' => 'Background photo 1', 'type' => 'image', 'remove' => 'Remove this photo and use the PUP OUS building', 'help' => 'JPG or PNG, wide and sharp (1920 x 1080 pixels or more). The home page background shows the photos in turn. Leave empty to use the PUP OUS building.'],
            'landing.hero_photo_2' => ['label' => 'Background photo 2', 'type' => 'image', 'remove' => 'Remove this photo and use the PUP main building', 'help' => 'Leave empty to use the PUP main building.'],
            'landing.hero_photo_3' => ['label' => 'Background photo 3', 'type' => 'image', 'remove' => 'Remove this photo and use the PUP garden', 'help' => 'Leave empty to use the PUP garden.'],
            'landing.hero_photo_4' => ['label' => 'Background photo 4', 'type' => 'image', 'remove' => 'Remove this photo', 'help' => 'Optional. Leave empty for three photos.'],
            'landing.join_steps' => ['label' => 'How to join steps', 'type' => 'join_steps', 'default' => LandingService::DEFAULT_JOIN_STEPS, 'help' => 'Four lines, one for each step, written as Title | Description.'],
            'landing.benefits' => ['label' => 'Why join AGILE', 'type' => 'benefits', 'default' => LandingService::DEFAULT_BENEFITS, 'help' => 'Three to six lines, one for each benefit, written as Title | Description. Only promise what AGILE really gives.'],
            'landing.skills' => ['label' => 'IT skills members build', 'type' => 'taglines', 'default' => LandingService::DEFAULT_SKILLS, 'help' => 'Separate them with commas. Shown under Why join AGILE, next to the latest past events.'],
            'landing.show_sections' => ['label' => 'Sections to show', 'type' => 'sections', 'help' => 'Gallery and What AGILE does are off by default; committees are in the nav bar. Gallery shows up to 6 photos. A section with nothing to show stays hidden even when ticked.'],
        ],
        'Log in page' => [
            'login.photo' => ['label' => 'Photo', 'type' => 'image', 'remove' => 'Remove this photo and show the PUP lagoon photo', 'help' => 'JPG or PNG, landscape works best. Shown on the right of the Log in page. Leave empty for the PUP lagoon photo.'],
            'login.caption_title' => ['label' => 'Caption title', 'type' => 'text', 'default' => self::LOGIN_CAPTION_TITLE, 'help' => 'The large line on the card over the photo.'],
            'login.caption_text' => ['label' => 'Caption text', 'type' => 'text', 'default' => self::LOGIN_CAPTION_TEXT, 'help' => 'The smaller line under it.'],
        ],
    ];

    public function __construct(
        private readonly SettingRepository $settings = new SettingRepository(),
        private readonly FileStorageService $files = new FileStorageService(),
    ) {
    }

    /** @return array{values: array<string, string>} */
    public function current(): array
    {
        authorize('admin.settings');

        $values = [];

        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => $field) {
                $values[$key] = (string) $this->settings->value($key, $field['default'] ?? '');
            }
        }

        $landing = new LandingService();
        $values['landing.show_sections'] = json_encode($landing->shownSections(), JSON_THROW_ON_ERROR);
        $values['landing.join_steps'] = $landing->joinStepsText();

        return ['values' => $values];
    }

    /**
     * Saves nothing unless everything is valid.
     *
     * @param array<string, mixed> $input Field names use underscores for the dots in each key.
     * @param array<string, array<string, mixed>> $images Uploaded files by setting key (landing.hero_image,
     *                                                    login.photo, email.banner). A key that is missing keeps its current image.
     * @return array<string, string> Errors by field name. Empty when saved.
     */
    public function save(array $input, array $images = []): array
    {
        authorize('admin.settings');

        $errors = [];
        $clean = [];

        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => $field) {
                $name = self::fieldName($key);

                if ($field['type'] === 'image') {
                    continue;
                }

                if ($field['type'] === 'sections') {
                    $clean[$key] = $this->sectionsFrom($input[$name] ?? []);
                    // Remembers which sections this list was chosen from, so a section added later starts shown.
                    $clean['landing.known_sections'] = json_encode(array_keys(LandingService::SECTIONS), JSON_THROW_ON_ERROR);

                    continue;
                }

                $value = is_string($input[$name] ?? null) ? trim($input[$name]) : '';
                $error = $this->check($field, $value);

                if ($error !== null) {
                    $errors[$name] = $error;
                }

                $clean[$key] = $field['type'] === 'bool' ? ($value === '1' ? '1' : '0') : $value;
            }
        }

        $imageKeys = self::imageKeys();
        $images = array_intersect_key($images, array_flip($imageKeys));

        foreach ($images as $key => $image) {
            try {
                $this->files->validate($image, ['jpg', 'jpeg', 'png']);
            } catch (FileRejectedException $exception) {
                $errors[self::fieldName($key)] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        $previous = [];

        foreach ($imageKeys as $key) {
            $previous[$key] = (string) $this->settings->value($key, '');

            if (isset($images[$key])) {
                $clean[$key] = $this->files->store($images[$key], 'media', ['jpg', 'jpeg', 'png'])['stored_path'];
            } elseif (($input[self::fieldName($key) . '_remove'] ?? '') === '1') {
                $clean[$key] = '';
            }
        }

        Database::transaction(function () use ($clean): void {
            $changed = [];

            foreach ($clean as $key => $value) {
                $before = (string) $this->settings->value($key, '');

                if ($before !== $value) {
                    $this->settings->set($key, $value, (int) current_user_id());
                    $changed[$key] = ['before' => $before, 'after' => $value];
                }
            }

            if ($changed !== []) {
                AuditService::log('settings.updated', 'settings', null, $changed);
            }
        });

        foreach ($previous as $key => $path) {
            if ($path !== '' && isset($clean[$key]) && $clean[$key] !== $path) {
                $this->files->delete($path);
            }
        }

        return [];
    }

    /** @return list<string> The settings that hold an uploaded image. */
    public static function imageKeys(): array
    {
        $keys = [];

        foreach (self::FIELDS as $fields) {
            foreach ($fields as $key => $field) {
                if ($field['type'] === 'image') {
                    $keys[] = $key;
                }
            }
        }

        return $keys;
    }

    /**
     * The photo and caption on the Log in page. Public, so anyone may read it.
     *
     * @return array{photo: string, title: string, text: string}
     */
    public static function loginSide(): array
    {
        $settings = new SettingRepository();
        $photo = (string) $settings->value('login.photo', '');

        return [
            'photo' => $photo === '' ? asset('img/campus/campus-lagoon.webp') : media_url($photo),
            'title' => (string) ($settings->value('login.caption_title', '') ?: self::LOGIN_CAPTION_TITLE),
            'text' => (string) ($settings->value('login.caption_text', '') ?: self::LOGIN_CAPTION_TEXT),
        ];
    }

    public static function fieldName(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    /** @param array<string, mixed> $field */
    private function check(array $field, string $value): ?string
    {
        return match ($field['type']) {
            'text' => $value === '' ? 'Please fill this in.' : (mb_strlen($value) > 200 ? 'Please keep this to 200 characters.' : null),
            'textarea' => $value === '' ? 'Please fill this in.' : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'Please enter a valid email address.' : null,
            'url' => $value !== '' && preg_match('#^https?://[^\s]+$#i', $value) !== 1 ? 'Please enter a full web address that starts with https://.' : null,
            'taglines' => LandingService::taglinesFrom($value) === [] ? 'Please enter at least one, separated by commas.' : (mb_strlen($value) > 200 ? 'Please keep this to 200 characters.' : null),
            'join_steps' => $this->checkJoinSteps($value),
            'benefits' => $this->checkBenefits($value),
            'int' => ctype_digit($value) && (int) $value >= $field['min'] && (int) $value <= $field['max'] ? null : "Please enter a whole number from {$field['min']} to {$field['max']}.",
            default => null,
        };
    }

    private function checkJoinSteps(string $value): ?string
    {
        $steps = LandingService::joinStepsFrom($value);

        if (count($steps) !== LandingService::JOIN_STEP_COUNT) {
            return 'Please write exactly ' . LandingService::JOIN_STEP_COUNT . ' lines, one for each step.';
        }

        foreach ($steps as $step) {
            if ($step['title'] === '' || $step['text'] === '') {
                return 'Please write each line as Title | Description.';
            }
        }

        return null;
    }

    private function checkBenefits(string $value): ?string
    {
        $benefits = LandingService::joinStepsFrom($value);

        if (count($benefits) < LandingService::BENEFITS_MIN || count($benefits) > LandingService::BENEFITS_MAX) {
            return 'Please write ' . LandingService::BENEFITS_MIN . ' to ' . LandingService::BENEFITS_MAX . ' lines, one for each benefit.';
        }

        foreach ($benefits as $benefit) {
            if ($benefit['title'] === '' || $benefit['text'] === '' || mb_strlen($benefit['title']) > 60 || mb_strlen($benefit['text']) > 200) {
                return 'Please write each line as Title | Description, with a short title.';
            }
        }

        return null;
    }

    private function sectionsFrom(mixed $value): string
    {
        $chosen = is_array($value) ? $value : [];

        return json_encode(array_values(array_intersect(array_keys(LandingService::SECTIONS), $chosen)), JSON_THROW_ON_ERROR);
    }
}
