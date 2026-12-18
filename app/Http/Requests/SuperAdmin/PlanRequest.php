<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create (POST) or update (PUT = all fields, PATCH = only the fields sent) a plan.
 */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Trim text; clean the bullet HTML and drop empty bullets.
        $this->merge(array_filter([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'tagline' => is_string($this->tagline) ? trim($this->tagline) : $this->tagline,
            'discount_label' => is_string($this->discount_label) ? trim($this->discount_label) : $this->discount_label,
            'badge' => is_string($this->badge) ? (trim($this->badge) === '' ? null : trim($this->badge)) : $this->badge,
            'highlights' => is_array($this->highlights)
                ? array_values(array_filter(
                    array_map(fn ($h) => is_string($h) ? self::cleanBullet($h) : $h, $this->highlights),
                    fn ($h) => ! is_string($h) || self::bulletText($h) !== '',
                ))
                : $this->highlights,
        ], fn ($v, $k) => $this->has($k), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * A pricing bullet is short rich text from the editor: keep only bold, italic and
     * underline, with no attributes (the website shows it as HTML).
     */
    public static function cleanBullet(string $html): string
    {
        // script / style blocks go away with their content
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags($html, '<strong><b><em><i><u>');
        // drop every attribute, e.g. <strong onclick="..."> → <strong>
        $html = preg_replace('/<(\/?)(strong|b|em|i|u)\b[^>]*>/i', '<$1$2>', $html);
        $html = preg_replace(['/<(\/?)b>/i', '/<(\/?)i>/i'], ['<$1strong>', '<$1em>'], $html);
        $html = str_replace(["\u{00A0}", '&nbsp;'], ' ', $html);

        return trim(preg_replace('/\s+/u', ' ', $html));
    }

    /** The visible text of a bullet (for the length check). */
    public static function bulletText(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function rules(): array
    {
        /** @var Plan|null $plan */
        $plan = $this->route('plan');
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        // A promo end date in the past is refused, unless it is the date already saved.
        $endsAt = ['nullable', 'date'];
        if ($this->input('discount_ends_at') !== $plan?->discount_ends_at?->format('Y-m-d')) {
            $endsAt[] = 'after_or_equal:today';
        }

        return [
            'name' => [$required, 'string', 'min:2', 'max:100',
                Rule::unique('plans', 'name')->ignore($plan?->id)->whereNull('deleted_at')],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price' => [$required, 'numeric', 'min:1', 'max:99999999'],
            'max_employees' => [$required, 'integer', 'min:0', 'max:1000000'],
            'highlights' => ['sometimes', 'nullable', 'array', 'max:20'],
            // 120 visible characters; the HTML itself may be longer (bold/italic tags)
            'highlights.*' => ['string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && mb_strlen(self::bulletText($value)) > 120) {
                    $fail('Keep each bullet under 120 characters.');
                }
            }],
            'modules' => [$required, 'array', 'min:1'],
            'modules.*' => ['string', 'distinct', Rule::in(Plan::MODULES)],
            'is_popular' => ['sometimes', 'boolean'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
            'discount_percent' => ['sometimes', 'nullable', 'integer', 'between:1,90'],
            'discount_label' => ['nullable', 'string', 'max:100', 'required_with:discount_percent'],
            'discount_ends_at' => array_merge(['sometimes'], $endsAt),
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A plan with this name already exists.',
            'badge.max' => 'Keep the badge under 30 characters.',
            'modules.min' => 'Pick at least one module.',
            'modules.*.in' => 'Unknown module: :input.',
            'discount_percent.between' => 'The discount must be 1 to 90%.',
            'discount_label.required_with' => 'Enter a promo name (e.g. Launch promo).',
            'discount_ends_at.after_or_equal' => 'The promo end date has already passed.',
        ];
    }
}
