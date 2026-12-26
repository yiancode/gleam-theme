/// <reference types="vite/client" />

declare module '*.css' {
  const content: string;
  export default content;
}

declare module '@alpinejs/focus' {
  const plugin: (Alpine: unknown) => void;
  export default plugin;
}

declare module '@alpinejs/intersect' {
  const plugin: (Alpine: unknown) => void;
  export default plugin;
}

declare module '@alpinejs/persist' {
  const plugin: (Alpine: unknown) => void;
  export default plugin;
}
