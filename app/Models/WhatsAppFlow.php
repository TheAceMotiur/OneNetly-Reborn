<?php

namespace App\Models;

use Database\Factories\WhatsAppFlowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $profile_id
 * @property string $name
 * @property string $trigger_type
 * @property string $trigger_keyword
 * @property string|null $description
 * @property array<int, array<string, mixed>> $steps
 * @property bool $is_active
 */
#[Fillable(['profile_id', 'name', 'trigger_type', 'trigger_keyword', 'description', 'steps', 'is_active'])]
class WhatsAppFlow extends Model
{
    /** @use HasFactory<WhatsAppFlowFactory> */
    use HasFactory;

    public const STEP_MESSAGE = 'message';

    public const STEP_DELAY = 'delay';

    public const STEP_TAG = 'tag';

    public const STEP_CONDITION = 'condition';

    public const STEP_ASSIGN = 'assign';

    public const STEP_WEBHOOK = 'webhook';

    public const STEP_SUBFLOW = 'subflow';

    public const STEP_FORM = 'form';

    public const STEP_APPOINTMENT = 'appointment';

    public const TRIGGER_KEYWORD = 'keyword';

    public const TRIGGER_NEW_CONTACT = 'new_contact';

    public const CONDITION_MESSAGE = 'message';

    public const CONDITION_TAG = 'tag';

    public const END = 'end';

    /**
     * The step types a flow may contain.
     *
     * @var list<string>
     */
    public const STEP_TYPES = [
        self::STEP_MESSAGE,
        self::STEP_DELAY,
        self::STEP_TAG,
        self::STEP_CONDITION,
        self::STEP_ASSIGN,
        self::STEP_WEBHOOK,
        self::STEP_SUBFLOW,
        self::STEP_FORM,
        self::STEP_APPOINTMENT,
    ];

    /**
     * The ways a flow can start.
     *
     * @var list<string>
     */
    public const TRIGGERS = [self::TRIGGER_KEYWORD, self::TRIGGER_NEW_CONTACT];

    /**
     * What a condition step can test.
     *
     * @var list<string>
     */
    public const CONDITIONS = [self::CONDITION_MESSAGE, self::CONDITION_TAG];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'whatsapp_flows';

    /**
     * The page this flow belongs to.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * Contacts travelling through this flow.
     *
     * @return HasMany<WhatsAppFlowSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(WhatsAppFlowSession::class, 'whatsapp_flow_id');
    }

    /**
     * Whether a node type pauses the run until something outside it happens.
     */
    public static function isWaitingType(string $type): bool
    {
        return $type === self::STEP_FORM;
    }

    /**
     * Determine whether an inbound message starts this flow.
     */
    public function matches(string $body): bool
    {
        if (! $this->is_active || ! $this->startsOnKeyword() || trim((string) $this->trigger_keyword) === '') {
            return false;
        }

        $keywords = array_filter(array_map(
            fn (string $keyword): string => mb_strtolower(trim($keyword)),
            explode(',', (string) $this->trigger_keyword),
        ));

        $message = mb_strtolower(trim($body));

        foreach ($keywords as $keyword) {
            if ($keyword !== '' && str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the flow starts when a contact writes for the first time.
     */
    public function startsOnNewContact(): bool
    {
        return $this->trigger_type === self::TRIGGER_NEW_CONTACT;
    }

    /**
     * Determine whether the flow starts on matching keywords.
     */
    public function startsOnKeyword(): bool
    {
        return $this->trigger_type !== self::TRIGGER_NEW_CONTACT;
    }

    /**
     * The steps keyed by their stable node id, in run order.
     *
     * @return array<string, array<string, mixed>>
     */
    public function nodes(): array
    {
        $nodes = [];

        foreach (array_values(is_array($this->steps) ? $this->steps : []) as $index => $step) {
            if (! is_array($step)) {
                continue;
            }

            $nodes[self::nodeId($step, $index)] = $step;
        }

        return $nodes;
    }

    /**
     * One step by node id.
     *
     * @return array<string, mixed>|null
     */
    public function node(string $id): ?array
    {
        return $this->nodes()[$id] ?? null;
    }

    /**
     * The node id stored on a step, falling back to its position.
     *
     * @param  array<string, mixed>  $step
     */
    public static function nodeId(array $step, int $index): string
    {
        $id = trim((string) ($step['id'] ?? ''));

        return $id !== '' ? $id : 's'.($index + 1);
    }

    /**
     * The node id at a position in the flow.
     */
    public function nodeIdAt(int $index): ?string
    {
        $ids = array_keys($this->nodes());

        return $ids[$index] ?? null;
    }

    /**
     * The step after this one, or END when it is the last step.
     */
    public function nextNode(string $id): string
    {
        $ids = array_keys($this->nodes());
        $position = array_search($id, $ids, true);

        if ($position === false || ! isset($ids[$position + 1])) {
            return self::END;
        }

        return $ids[$position + 1];
    }

    /**
     * The node the runner should start on.
     */
    public function firstNode(): string
    {
        return $this->nodeIdAt(0) ?? self::END;
    }

    /**
     * The position of a node, or the step count when the flow has finished.
     */
    public function nodeIndex(?string $id): int
    {
        if ($id === null || $id === '' || $id === self::END) {
            return count($this->nodes());
        }

        $position = array_search($id, array_keys($this->nodes()), true);

        return $position === false ? count($this->nodes()) : $position;
    }

    /**
     * Every node id a branch target may point at.
     *
     * @return list<string>
     */
    public function nodeIds(): array
    {
        return array_keys($this->nodes());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
