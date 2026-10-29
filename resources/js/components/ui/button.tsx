import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger';
type Size = 'sm' | 'md';

const variants: Record<Variant, string> = {
    primary:
        'bg-brand text-brand-foreground shadow-sm hover:bg-brand-strong focus-visible:outline-brand',
    secondary:
        'bg-white text-slate-700 ring-1 ring-slate-300 ring-inset shadow-sm hover:bg-slate-50 focus-visible:outline-brand',
    ghost: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-brand',
    danger: 'bg-red-600 text-white shadow-sm hover:bg-red-700 focus-visible:outline-red-600',
};

const sizes: Record<Size, string> = {
    sm: 'h-8 gap-1.5 px-3 text-sm',
    md: 'h-10 gap-2 px-4 text-sm',
};

export function buttonClasses(
    variant: Variant = 'primary',
    size: Size = 'md',
    className?: string,
) {
    return cn(
        'inline-flex items-center justify-center rounded-lg font-medium whitespace-nowrap transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50',
        variants[variant],
        sizes[size],
        className,
    );
}

type ButtonProps = ComponentProps<'button'> & {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
    icon?: ReactNode;
};

export function Button({
    variant = 'primary',
    size = 'md',
    loading = false,
    icon,
    className,
    children,
    disabled,
    type = 'button',
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            disabled={disabled || loading}
            className={buttonClasses(variant, size, className)}
            {...props}
        >
            {loading ? <Spinner className="size-4" /> : icon}
            {children}
        </button>
    );
}

type ButtonLinkProps = Omit<ComponentProps<typeof Link>, 'size'> & {
    variant?: Variant;
    size?: Size;
    icon?: ReactNode;
};

export function ButtonLink({
    variant = 'primary',
    size = 'md',
    icon,
    className,
    children,
    ...props
}: ButtonLinkProps) {
    return (
        <Link className={buttonClasses(variant, size, className)} {...props}>
            {icon}
            {children}
        </Link>
    );
}
