<?php

declare(strict_types=1);

namespace App\View\Components\Ui;

use App\Support\PanelState;
use Illuminate\Contracts\View\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * Collapsible section card. Collapsed by default; the user's last state is remembered (PanelState).
 * Opens automatically when any of its $fields has a validation error.
 *
 *   <x-ui.panel key="settings.integrations.line" title="LINE Messaging API"
 *               description="ส่งแจ้งเตือนถึงลูกค้าผ่าน LINE OA" :fields="['line_channel_id', 'line_channel_secret']">
 *       <x-slot:status><span class="badge badge-muted">ยังไม่ตั้งค่า</span></x-slot:status>
 *       <x-ui.hint :links="['line-developers-console', 'line-messaging-api-docs']"> … </x-ui.hint>
 *       <form …> … </form>
 *   </x-ui.panel>
 */
final class Panel extends Component
{
    public readonly bool $open;

    /** @param list<string> $fields */
    public function __construct(
        PanelState $state,
        public string $key,
        public string $title,
        public ?string $description = null,
        public array $fields = [],
    ) {
        if (! preg_match(PanelState::KEY_PATTERN, $key)) {
            throw new InvalidArgumentException("Invalid panel key [{$key}] — use a dotted slug like settings.security.two-factor");
        }

        $errors = session('errors');
        $hasErrors = $fields !== [] && $errors instanceof ViewErrorBag && $errors->getBag('default')->hasAny($fields);

        $this->open = $hasErrors || $state->isOpen($key);
    }

    public function domId(): string
    {
        return 'panel-'.str_replace('.', '-', $this->key);
    }

    public function render(): View
    {
        return view('components.ui.panel');
    }
}
