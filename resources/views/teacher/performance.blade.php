<x-app-layout title="Performance" subtitle="This month so far">
    <div class="grid-auto">
        <x-stat label="Classes taught" :value="$classes->count()" :note="$completed . ' marked completed'" icon="calendar" tone="green" />
        <x-stat label="On-time joins" :value="$onTimeRate === null ? '-' : $onTimeRate . '%'" note="Within 3 minutes of start" icon="check" tone="blue" />
        <x-stat label="Late joins" :value="$late->count()" note="After the grace period" icon="clock" tone="red" />
        <x-stat label="Homework to review" :value="$toReview" :note="$reviewed . ' reviewed this month'" icon="book" tone="amber" />
    </div>

    <section class="card" style="padding:0">
        <div class="cardhead"><h2>Late joins this month</h2></div>
        <div class="scroll">
            <table class="tbl" style="min-width:480px">
                <thead><tr><th>Date</th><th>Student</th><th>Subject</th><th>Late by</th></tr></thead>
                <tbody>
                @forelse ($late as $c)
                    <tr>
                        <td>{{ $c->startsFor(auth()->user())->format('D d M, H:i') }}</td>
                        <td>{{ $c->student->name }}</td>
                        <td>{{ $c->subject }}</td>
                        <td><span class="pill late">{{ $c->teacherLateMinutes() }} min</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No late joins. Great job!</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
