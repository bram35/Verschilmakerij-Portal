import { ShieldAlert } from 'lucide-react';

export default function AvgNotice() {
    return (
        <div
            role="note"
            className="flex gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100"
        >
            <ShieldAlert className="mt-0.5 size-5 shrink-0" />
            <div>
                <p className="font-semibold">Houd rekening met de AVG</p>
                <p className="text-sm">
                    Vermeld alleen dát iemand afwezig is en hoe lang. Schrijf
                    nooit de reden of medische details op, zoals de ziekte of
                    klachten.
                </p>
            </div>
        </div>
    );
}
