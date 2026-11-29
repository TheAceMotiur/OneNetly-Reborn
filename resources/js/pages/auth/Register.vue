<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { translate, useI18n } from '@/lib/i18n';
import { login } from '@/routes';
import { store } from '@/routes/register';

const { locale, t } = useI18n();

defineProps<{
    passwordRules: string;
    email?: string | null;
}>();

defineOptions({
    layout: {
        title: translate('Create an account'),
        description: translate(
            'Enter your details below to create your account',
        ),
    },
});
</script>

<template>
    <Head :title="t('Register')" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">{{ t('Name') }}</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    :placeholder="t('Full name')"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">{{ t('Email address') }}</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                    :value="email ?? ''"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{ t('Password') }}</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password"
                    :placeholder="t('Password')"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">{{
                    t('Confirm password')
                }}</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    :placeholder="t('Confirm password')"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="grid gap-2">
                <label
                    class="flex items-start gap-2 text-sm text-muted-foreground"
                >
                    <input
                        type="checkbox"
                        name="terms"
                        value="1"
                        :tabindex="5"
                        class="mt-0.5 size-4 rounded border-input"
                    />
                    <span>
                        {{ t('I agree to the') }}
                        <Link
                            href="/terms"
                            class="underline underline-offset-4"
                            >{{ t('Terms of Service') }}</Link
                        >
                        {{ t('and') }}<Link
                            href="/privacy"
                            class="underline underline-offset-4"
                            :class="locale === 'ar' ? '' : 'ms-1'"
                            >{{ t('Privacy Policy') }}</Link
                        >.
                    </span>
                </label>
                <InputError :message="errors.terms" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="6"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                {{ t('Create account') }}
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {{ t('Already have an account?') }}
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="7"
                >{{ t('Log in') }}</TextLink
            >
        </div>
    </Form>
</template>
