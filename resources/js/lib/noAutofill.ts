/** Atributos que afastam o preenchimento automatico do navegador e de gerenciadores de senha. */
const ignoreManagers = {
    'data-lpignore': 'true',
    'data-1p-ignore': 'true',
    'data-bwignore': 'true',
    'data-form-type': 'other',
    autocapitalize: 'off',
    autocorrect: 'off',
    spellcheck: 'false',
} as const;

export const pinAttrs = {
    ...ignoreManagers,
    autocomplete: 'one-time-code',
    inputmode: 'numeric',
    maxlength: 6,
    pattern: '[0-9]{6}',
} as const;

export const secretAttrs = {
    ...ignoreManagers,
    autocomplete: 'new-password',
} as const;

export const plainTextAttrs = {
    'data-lpignore': 'true',
    'data-1p-ignore': 'true',
    autocomplete: 'off',
} as const;
