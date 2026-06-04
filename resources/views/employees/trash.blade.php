<x-layout title="Trash Employees">
    <div class="card-glass">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($employees as $e)
                    <tr>
                        <td>{{ $e->employee_code }}</td>
                        <td>{{ $e->full_name }}</td>
                        <td>
                            <form method="POST" action="{{ route('employees.restore', $e->id) }}" class="inline">
                                @csrf
                                <button class="btn btn-primary">Restore</button>
                            </form>

                            <form method="POST" action="{{ route('employees.forceDelete', $e->id) }}" class="inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger">Delete Permanently</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $employees->links() }}
    </div>
</x-layout>