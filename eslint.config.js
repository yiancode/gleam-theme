import ts from '@typescript-eslint/eslint-plugin';
import parser from '@typescript-eslint/parser';

export default [{
  files: ['assets/src/**/*.ts'],
  languageOptions: { parser },
  plugins: { '@typescript-eslint': ts },
  rules: {
    'no-dupe-keys': 'error',
    'no-unreachable': 'error',
    'no-debugger': 'error',
    'no-constant-binary-expression': 'error',
    'no-unsafe-finally': 'error',
    '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_', caughtErrors: 'none' }],
  },
}];
