{{-- F-083 standings: points per learner for each class. No learner is named. --}}
<table class="w-full text-sm">
    <caption class="sr-only">{{ __('Points per learner in each class') }}</caption>
    <thead>
        <tr class="text-start text-gray-500">
            <th scope="col" class="py-1 text-start font-medium">{{ __('Rank') }}</th>
            <th scope="col" class="py-1 text-start font-medium">{{ __('Class') }}</th>
            <th scope="col" class="py-1 text-end font-medium">{{ __('Learners') }}</th>
            <th scope="col" class="py-1 text-end font-medium">{{ __('Points per learner') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($standings as $row)
            <tr class="border-t border-gray-200 dark:border-white/10">
                <td class="py-1.5">{{ $row['rank'] }}</td>
                <td class="py-1.5">{{ $row['name'] }}</td>
                <td class="py-1.5 text-end">{{ $row['learners'] }}</td>
                <td class="py-1.5 text-end">{{ $row['score'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
