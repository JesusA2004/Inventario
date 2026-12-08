/**
 * Soft, professional badge color tokens. The backend enums (AssetStatus,
 * PartStatus, LoanStatus, AuditItemStatus) expose a matching `color()` value
 * so the frontend never has to duplicate status → color decisions.
 */
export const statusColorClasses: Record<string, string> = {
    green: 'bg-p-mint text-p-mint-ink border-transparent',
    blue: 'bg-p-sky text-p-sky-ink border-transparent',
    red: 'bg-p-rose text-p-rose-ink border-transparent',
    amber: 'bg-p-lemon text-p-lemon-ink border-transparent',
    slate: 'bg-p-slate text-p-slate-ink border-transparent',
    gray: 'bg-p-slate text-p-slate-ink border-transparent',
    violet: 'bg-p-lilac text-p-lilac-ink border-transparent',
    teal: 'bg-p-aqua text-p-aqua-ink border-transparent',
    orange: 'bg-p-peach text-p-peach-ink border-transparent',
};

export function statusColorClass(color?: string | null): string {
    return statusColorClasses[color ?? 'gray'] ?? statusColorClasses.gray;
}
