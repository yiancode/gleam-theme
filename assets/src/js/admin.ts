import '../css/main.css';

document.addEventListener('DOMContentLoaded', () => {
  const inputs = document.querySelectorAll<HTMLInputElement>('.doip-color');
  for (const input of inputs) {
    input.addEventListener('input', () => {
      input.style.borderLeft = `6px solid ${input.value || '#ccc'}`;
    });
    input.dispatchEvent(new Event('input'));
  }
});
