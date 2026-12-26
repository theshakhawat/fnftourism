import { router, useForm } from '@inertiajs/react';
import { NotebookPen, Trash2 } from 'lucide-react';
import FormField from '@/Components/Form/FormField';
import SubmitButton from '@/Components/Form/SubmitButton';
import TextArea from '@/Components/Form/TextArea';
import PanelCard from '@/Components/Panel/PanelCard';

/** The team's follow-up notes on a booking request, newest first. Travelers never see them. */
export default function BookingNotes({ bookingId, notes }) {
    const { data, setData, post, processing, errors, reset } = useForm({ body: '' });

    function submit(event) {
        event.preventDefault();
        post(`/admin/bookings/${bookingId}/notes`, { preserveScroll: true, onSuccess: () => reset() });
    }

    return (
        <PanelCard title="Follow-up notes" description="Only admins see these.">
            <form onSubmit={submit} noValidate className="space-y-3">
                <FormField error={errors.body}>
                    <TextArea
                        rows={2}
                        value={data.body}
                        onChange={(e) => setData('body', e.target.value)}
                        placeholder="e.g. Called, asked to call again tomorrow"
                        aria-label="New note"
                        maxLength={1000}
                        error={errors.body}
                    />
                </FormField>
                <SubmitButton
                    processing={processing}
                    processingLabel="Adding..."
                    icon={NotebookPen}
                    disabled={processing || data.body.trim() === ''}
                    className="w-auto px-4 py-2"
                >
                    Add note
                </SubmitButton>
            </form>

            {notes.length > 0 && (
                <ul className="mt-5 divide-y divide-gray-100 border-t border-gray-100">
                    {notes.map((note) => (
                        <li key={note.id} className="flex items-start gap-3 py-3">
                            <div className="min-w-0 flex-1">
                                <p className="text-sm break-words whitespace-pre-line text-ink">{note.body}</p>
                                <p className="mt-1 text-xs text-gray-400" title={note.written_at}>
                                    {note.author} · {note.written}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => router.delete(`/admin/bookings/${bookingId}/notes/${note.id}`, { preserveScroll: true })}
                                className="grid size-8 shrink-0 place-items-center rounded-lg text-gray-400 transition-colors hover:bg-red-50 hover:text-red-600"
                                aria-label="Delete note"
                                title="Delete note"
                            >
                                <Trash2 className="size-4" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </PanelCard>
    );
}
