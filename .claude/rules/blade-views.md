---
paths:
  - "**/*.blade.php"
---
# Blade views

- Location: `Modules/<Name>/resources/views/<area>/theme_one/<section>/<page>.blade.php`, referenced as
  `<alias>::<area>.theme_one.<section>.<page>` (alias is lowercase: `restaurant`, `shop`, `school`).
  School has no theme folder.
- Extend the existing layout of that area, e.g. `@extends('restaurant::admin.theme_one.component.layout')`.
  Copy the `@section` names from a sibling page. Don't write a new `<html>` shell.
- Use the stack that is already loaded: Bootstrap 5.3 classes, Bootstrap Icons (`bi bi-*`), jQuery, Notyf for
  toasts, SweetAlert2 for confirm dialogs, Select2 for searchable selects. Don't add a new CDN library without asking.
- Escape output with `{{ }}`. Use `{!! !!}` only for HTML that the app produced itself, never for user input.
- Every form and AJAX call needs CSRF: `@csrf`, or the `X-CSRF-TOKEN` header from the `csrf-token` meta tag.
- Money: `Money::format($amount, $currency)`. Don't hard-code `Rs.`.
- Hide links and buttons the user can't use: `@if(auth()->user()->hasPermission('<key>'))`.
- Keep the restaurant's brand color (`theme_color` setting) working. Use the existing CSS variables, not fixed colors.
- After editing, check that the page renders by requesting it over HTTP (see the `smoke-test` skill). Don't
  render views from the CLI without `VIEW_COMPILED_PATH` (see CLAUDE.md).
