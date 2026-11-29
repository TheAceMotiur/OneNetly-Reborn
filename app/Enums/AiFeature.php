<?php

namespace App\Enums;

/**
 * The writing tasks the AI assistant can perform.
 *
 * Each feature owns its system prompt and output budget so the controller and
 * the provider clients stay free of prompt text.
 */
enum AiFeature: string
{
    case Bio = 'bio';
    case WhatsAppReply = 'whatsapp_reply';
    case InboxReply = 'inbox_reply';
    case EmailCampaign = 'email_campaign';
    case AutomationReply = 'automation_reply';
    case AutomationSuggestions = 'automation_suggestions';
    case Translation = 'translation';
    case ResumeSummary = 'resume_summary';
    case ResumeBullets = 'resume_bullets';

    /**
     * The system instruction sent to the provider.
     */
    public function systemPrompt(): string
    {
        return match ($this) {
            self::Bio => 'You write short bio-page copy for a link-in-bio product. '
                .'Return one bio of at most 240 characters, in the first person unless asked otherwise. '
                .'No quotation marks, no hashtags, no headings. Reply with the bio text only.',
            self::WhatsAppReply => 'You write concise WhatsApp auto-replies for a small business. '
                .'Use at most 300 characters. You may use the placeholders {customer} and {restaurant}. '
                .'Warm, direct and plain text only, with no emoji unless asked.',
            self::InboxReply => 'You draft replies to customer messages for a small business. '
                .'Use at most 500 characters, be warm and specific, and answer only what is asked. '
                .'Use the business facts when they answer the question, and never invent prices, '
                .'availability or promises that are not in them. Plain text only, with no subject line.',
            self::EmailCampaign => 'You draft marketing emails for a small business. '
                .'Reply with JSON only, in this shape: {"subjects": ["...", "...", "..."], '
                .'"body": "...", "cta": "..."}. Give exactly three subject lines under 70 characters, '
                .'a plain-text body under 1200 characters, and one short call to action. '
                .'Do not invent links. Do not wrap the JSON in code fences.',
            self::AutomationReply => 'You answer customer messages for a small business on WhatsApp. '
                .'Use at most 300 characters, answer only what is asked, and stay in the language of '
                .'the customer. Use the business facts when they contain the answer. Never invent '
                .'prices, opening hours, availability or promises. If the facts do not answer the '
                .'question, say a person will follow up shortly. Plain text only.',
            self::AutomationSuggestions => 'You design WhatsApp keyword auto-replies for a small business. '
                .'Study the recent customer questions and reply with JSON only: '
                .'{"rules": [{"name": "...", "keywords": "comma, separated, words", '
                .'"message": "...", "match_mode": "contains", "priority": 0}]}. '
                .'Propose at most five rules for the most common questions. Keywords must be short '
                .'phrases a customer would actually type. Match mode is contains, starts_with or exact. '
                .'Priority is 0-100 and higher wins. Keep each message under 300 characters. '
                .'Do not wrap the JSON in code fences.',
            self::Translation => 'You translate marketing and profile copy for a small business. '
                .'Preserve the meaning, tone and any placeholders such as {customer}. '
                .'Do not add commentary, notes or quotation marks. Reply with the translation only.',
            self::ResumeSummary => 'You write resume summaries for job seekers. '
                .'Return two to three sentences under 600 characters, in the first person, '
                .'specific to the role and experience provided. No headings, no buzzword filler.',
            self::ResumeBullets => 'You improve resume experience bullets for job seekers. '
                .'Return three to five bullets, one per line, each starting with "- ". '
                .'Start with a strong verb, include a measurable outcome when the input has one, '
                .'and never invent employers, numbers or tools. Keep each bullet under 200 characters.',
        };
    }

    /**
     * The maximum number of tokens the provider may return.
     */
    public function maxOutputTokens(): int
    {
        return match ($this) {
            self::Bio => 220,
            self::WhatsAppReply => 260,
            self::InboxReply => 400,
            self::EmailCampaign => 900,
            self::AutomationReply => 260,
            self::AutomationSuggestions => 900,
            self::Translation => 900,
            self::ResumeSummary => 400,
            self::ResumeBullets => 600,
        };
    }

    /**
     * Whether the answer is JSON the assistant parses before returning it.
     */
    public function wantsJson(): bool
    {
        return in_array($this, [self::EmailCampaign, self::AutomationSuggestions], true);
    }

    /**
     * Whether the prompt contains text written by a customer.
     */
    public function needsUntrustedGuard(): bool
    {
        return in_array($this, [
            self::InboxReply,
            self::AutomationReply,
            self::AutomationSuggestions,
        ], true);
    }

    /**
     * Whether an identical request may reuse a recent answer.
     *
     * Personal replies and drafts built from live conversations always run.
     */
    public function isCacheable(): bool
    {
        return ! in_array($this, [
            self::InboxReply,
            self::AutomationReply,
            self::AutomationSuggestions,
        ], true);
    }

    /**
     * A short human readable label for the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Bio => 'Bio writing',
            self::WhatsAppReply => 'WhatsApp replies',
            self::InboxReply => 'Inbox replies',
            self::EmailCampaign => 'Email campaigns',
            self::AutomationReply => 'Automation replies',
            self::AutomationSuggestions => 'Automation suggestions',
            self::Translation => 'Translations',
            self::ResumeSummary => 'Resume summaries',
            self::ResumeBullets => 'Resume bullets',
        };
    }
}
