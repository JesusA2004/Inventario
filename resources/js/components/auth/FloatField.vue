<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { ref } from 'vue';
import type { Component } from 'vue';

/**
 * Campo con etiqueta flotante e icono. La etiqueta es un <label for> real;
 * sube y se encoge al enfocar o cuando hay texto. Sin v-model: lo lee el
 * <Form> de Inertia por su `name`. type="password" agrega mostrar/ocultar.
 */
const props = defineProps<{
    id: string;
    name: string;
    label: string;
    icon: Component;
    type?: 'text' | 'email' | 'password';
    autocomplete?: string;
    invalid?: boolean;
    autofocus?: boolean;
    tabindex?: number;
}>();

const visible = ref(false);
const isPw = props.type === 'password';
</script>

<template>
    <div class="ff" :class="{ 'is-invalid': invalid, 'has-toggle': isPw }">
        <span class="ff__icon" aria-hidden="true">
            <component :is="icon" :size="18" :stroke-width="1.8" />
        </span>
        <input
            :id="id"
            :name="name"
            :type="isPw ? (visible ? 'text' : 'password') : type || 'text'"
            class="ff__input"
            placeholder=" "
            required
            :autofocus="autofocus"
            :tabindex="tabindex"
            :autocomplete="autocomplete"
            :autocapitalize="isPw || type === 'email' ? 'off' : undefined"
            :spellcheck="isPw || type === 'email' ? false : undefined"
            :aria-invalid="invalid || undefined"
        />
        <label :for="id" class="ff__label">{{ label }}</label>
        <button
            v-if="isPw"
            type="button"
            class="ff__toggle"
            tabindex="-1"
            :aria-pressed="visible"
            :aria-controls="id"
            :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" :size="18" aria-hidden="true" />
            <Eye v-else :size="18" aria-hidden="true" />
        </button>
    </div>
</template>

<style scoped>
.ff {
    position: relative;
}
.ff__input {
    width: 100%;
    height: 52px;
    padding: 20px 14px 5px 46px;
    border-radius: 10px;
    border: 1px solid var(--line);
    background: color-mix(in srgb, var(--surface) 82%, transparent);
    color: var(--ink);
    font-size: 1rem;
    outline: none;
    transition:
        border-color 0.2s ease,
        box-shadow 0.2s ease,
        background-color 0.2s ease;
}
.has-toggle .ff__input {
    padding-right: 54px;
}
.ff__input:hover {
    border-color: var(--ink-3);
}
.ff__input:focus {
    border-color: var(--accent);
    background: var(--surface);
    box-shadow: 0 0 0 3px var(--accent-soft);
}
.is-invalid .ff__input {
    border-color: var(--destructive);
}
.ff__input:-webkit-autofill {
    -webkit-text-fill-color: var(--ink);
    box-shadow: 0 0 0 40px var(--surface) inset;
}
.ff__icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ink-3);
    pointer-events: none;
    transition: color 0.2s ease;
}
.ff:focus-within .ff__icon {
    color: var(--accent);
}
.ff__label {
    position: absolute;
    left: 46px;
    right: 54px;
    top: 50%;
    transform: translateY(-50%);
    transform-origin: left top;
    color: var(--ink-3);
    font-size: 1rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    pointer-events: none;
    transition:
        transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
        color 0.2s ease,
        top 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.ff__input:focus ~ .ff__label,
.ff__input:not(:placeholder-shown) ~ .ff__label,
.ff__input:-webkit-autofill ~ .ff__label {
    top: 9px;
    transform: scale(0.78);
    color: var(--ink-2);
}
.ff__input:focus ~ .ff__label {
    color: var(--accent);
}
.ff__toggle {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 10px;
    color: var(--ink-3);
}
.ff__toggle:hover {
    color: var(--ink);
}
@media (prefers-reduced-motion: reduce) {
    .ff__label {
        transition: none;
    }
}
</style>
