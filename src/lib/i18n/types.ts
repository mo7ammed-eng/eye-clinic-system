export type Locale = 'ar' | 'en';

export type Direction = 'rtl' | 'ltr';

export type TranslationVars = Record<string, string | number>;

export type NestedStringKeys<T, Prefix extends string = ''> = {
  [Key in keyof T & string]: T[Key] extends string
    ? `${Prefix}${Key}`
    : NestedStringKeys<T[Key], `${Prefix}${Key}.`>;
}[keyof T & string];

export type DeepString<T> = {
  [Key in keyof T]: T[Key] extends string ? string : DeepString<T[Key]>;
};

export type TranslationKey = NestedStringKeys<typeof import('./en').en>;
