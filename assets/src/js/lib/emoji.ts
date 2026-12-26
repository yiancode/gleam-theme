/**
 * Shared emoji set + cursor-insertion helper for the comment box and moment
 * form. Kept tiny and curated rather than shipping a full picker library —
 * these are the faces people actually reach for in a friend-circle feed.
 */
export const EMOJI_SET: readonly string[] = [
  '😀', '😄', '😁', '😆', '😅', '🤣', '😊', '🙂',
  '😍', '😘', '😎', '🤔', '😴', '😭', '😂', '🥺',
  '👍', '👎', '👏', '🙏', '💪', '🤝', '🎉', '🔥',
  '❤️', '💔', '✨', '⭐', '☕', '🍻', '🌈', '🚀',
];

/**
 * Insert `text` at the caret of a textarea/input, preserving the surrounding
 * value and leaving the caret right after what was inserted. Falls back to
 * appending when no element/selection is available.
 */
export function insertAtCursor(
  el: HTMLTextAreaElement | HTMLInputElement | null,
  current: string,
  text: string,
): string {
  if (el === null || el.selectionStart === null || el.selectionEnd === null) {
    return current + text;
  }
  const start = el.selectionStart;
  const end = el.selectionEnd;
  const next = current.slice(0, start) + text + current.slice(end);
  // Restore the caret after Alpine flushes the new value back to the DOM.
  const caret = start + text.length;
  requestAnimationFrame(() => {
    el.focus();
    el.setSelectionRange(caret, caret);
  });
  return next;
}
