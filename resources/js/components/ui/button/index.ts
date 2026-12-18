import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Button } from "./Button.vue"

export const buttonVariants = cva(
  "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-btn text-[15px] font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-45 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-[18px] shrink-0 [&_svg]:shrink-0 outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand",
  {
    variants: {
      variant: {
        default: "bg-brand text-white hover:bg-brand-dark",
        outline:
          "border border-line bg-white text-ink-soft font-medium hover:bg-cream",
        brandOutline:
          "border border-brand bg-white text-brand-dark hover:bg-rose",
        destructive:
          "border border-rose-line bg-white text-brand-dark hover:bg-rose",
        pine: "bg-pine text-white hover:bg-pine/90",
        secondary: "bg-rose text-brand-dark hover:bg-rose/70",
        ghost: "text-ink-soft hover:bg-cream",
        link: "text-brand-dark underline-offset-4 hover:underline",
      },
      size: {
        "default": "h-12 px-5 has-[>svg]:px-4",
        "sm": "h-11 gap-1.5 px-4 has-[>svg]:px-3",
        "lg": "h-14 px-8 text-base",
        "icon": "size-11",
        "icon-sm": "size-11",
        "icon-lg": "size-12",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>
