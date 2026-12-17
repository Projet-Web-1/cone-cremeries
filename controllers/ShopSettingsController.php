<?php

namespace App\Controllers;

use App\Models\Shop;
use App\Providers\Auth;
use App\Providers\Csrf;
use App\Providers\ShopSchedule;
use App\Providers\Validator;
use App\Providers\View;
use InvalidArgumentException;

class ShopSettingsController
{
    private function context(string $id): ?array
    {
        $actor = Auth::requireUser(['owner', 'admin']);
        if (!$actor) return null;
        $sid = Validator::positiveInt($id);
        $shop = $sid === null ? null : (new Shop())->findManageableById($sid, $actor['id']);
        if (!$shop || $shop['deleted_at'] !== null) {
            http_response_code(404);
            View::render('error', ['status' => 404]);
            return null;
        }
        return [$shop, $actor];
    }

    private function render(array $shop, ?string $error = null, array $submitted = []): void
    {
        $groups = ShopSchedule::grouped((new Shop())->hours((int) $shop['id']));
        $days = [];
        foreach (ShopSchedule::DAYS as $day => $name) {
            $periods = array_map(static fn(array $p) => ['open' => substr($p['opens_at'], 0, 5), 'close' => substr($p['closes_at'], 0, 5)], $groups[$day]);
            if (is_array($submitted['hours'][$day] ?? null)) {
                $periods = array_values(array_filter($submitted['hours'][$day], 'is_array'));
                $periods = array_map(static fn(array $p) => [
                    'open' => is_string($p['open'] ?? null) ? $p['open'] : '',
                    'close' => is_string($p['close'] ?? null) ? $p['close'] : '',
                ], array_slice($periods, 0, 10));
            }
            $days[] = ['id' => $day, 'name' => $name, 'periods' => array_pad($periods, 10, ['open'=>'', 'close'=>''])];
        }
        foreach (['phone', 'website_url', 'timezone'] as $field) {
            if (isset($submitted[$field]) && is_string($submitted[$field])) $shop[$field] = $submitted[$field];
        }
        $shop['timezone'] = ShopSchedule::zone($shop['timezone'] ?? null)?->getName()
            ?? ShopSchedule::defaultTimezone($shop['province_code']);
        View::render('owner-shop-settings', [
            'shop' => $shop, 'days' => $days, 'timezones' => ShopSchedule::timezones(),
            'csrfToken' => Csrf::token(), 'error' => $error,
        ]);
    }

    public function index(string $id): void
    {
        $context = $this->context($id);
        if ($context) $this->render($context[0]);
    }

    public function save(string $id, array $data = []): void
    {
        $context = $this->context($id);
        if (!$context) return;
        [$shop, $actor] = $context;
        if (!Csrf::verify($data['csrf_token'] ?? null)) {
            http_response_code(403); View::render('error', ['status' => 403]); return;
        }
        try {
            $settings = [];
            foreach (['phone', 'website_url', 'timezone'] as $field) {
                $value = $data[$field] ?? ($field === 'timezone' ? ($shop['timezone'] ?? ShopSchedule::defaultTimezone($shop['province_code'])) : '');
                if (!is_string($value)) throw new InvalidArgumentException('Informations invalides.');
                $settings[$field] = trim($value);
            }
            if ($settings['phone'] !== '' && !preg_match('/\A[+0-9() .-]{7,25}\z/', $settings['phone'])) throw new InvalidArgumentException('Numéro de téléphone invalide.');
            if ($settings['website_url'] !== '' && (strlen($settings['website_url']) > 2048
                || !filter_var($settings['website_url'], FILTER_VALIDATE_URL)
                || !in_array(strtolower((string) parse_url($settings['website_url'], PHP_URL_SCHEME)), ['http','https'], true))) {
                throw new InvalidArgumentException('Entre une adresse de site HTTP(S) valide.');
            }
            if (!ShopSchedule::zone($settings['timezone'])) throw new InvalidArgumentException('Choisis un fuseau horaire canadien.');
            $settings['phone'] = $settings['phone'] ?: null;
            $settings['website_url'] = $settings['website_url'] ?: null;
            $hours = ShopSchedule::normalizeHours($data['hours'] ?? null);
            (new Shop())->updatePublicSettings((int) $shop['id'], $actor['id'], $settings, $hours);
        } catch (InvalidArgumentException $error) {
            http_response_code(422); $this->render($shop, $error->getMessage(), $data); return;
        } catch (\DomainException $error) {
            http_response_code(403); View::render('error', ['status' => 403]); return;
        }
        View::notify('Horaires et coordonnées enregistrés.');
        View::redirect('mes-cremeries/' . $shop['id'] . '/informations');
    }
}
