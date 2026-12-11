# HIFIVE Web Design Guidelines

The CSS variables in `assets/style.css` define the shared visual styles. Update these variables and shared components when making site-wide changes.

| Area | Guidelines |
| --- | --- |
| Backgrounds and text | Use off-white `#fcfcfa` for pages, white for forms and cards, and light grey `#f0f0ed` for sections. Use `#202325` for body text and `#65676a` for secondary text. |
| Accent colours | Use muted plum `#6c5963` for focus and interaction, burgundy `#712034` for purchase buttons, and `#983f3a` for destructive actions and errors. |
| Typography | Use Cormorant Garamond for storefront display headings. Use Manrope for body text, navigation, controls, and admin pages. The default body size is 16px, and standard buttons use 13px. |
| Corner radii | Use 12px for inputs, 16px for admin cards, 24px for product images (20px on narrow screens), 32px for large editorial surfaces, and pill-shaped corners for primary buttons. |
| Spacing | Use 8px, 12px, and 16px for compact spacing and 24px for standard card spacing. Use a 24px horizontal gap in desktop product grids and tighter gaps on narrow screens. |

## Shared components

- **Buttons.** Use `.btn` for primary actions, `.btn-outline` for secondary actions, and `.text-link` for text links. Product Details and New In share `.btn-purchase`. Keep keyboard focus visible, use touch targets of at least 44px, and make disabled states easy to recognise.
- **Product cards.** Use `product_card()` in `app/bootstrap.php` for standard listings. The card uses a 3:4 image, product name, price, and shared wishlist and colour controls. Recommendation cards can also show why an item was suggested. The standard grid uses four columns on desktop, three on tablets, and two on phones.
- **Admin cards.** Use `.admin-card` for management forms and lists, and `.dash-card` or `.dash-metric` for dashboard data. Use the shared card radius and spacing variables.
- **Navigation.** Maintain the storefront navigation in `index.php`. Standard pages share a header, the home hero uses a translucent gradient treatment, and checkout uses a simplified header. The admin area uses a separate sidebar.
- **Motion.** Reuse the existing hover, focus, and press feedback. Any new motion must respect `prefers-reduced-motion`.
