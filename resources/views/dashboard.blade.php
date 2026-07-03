<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Zoom Clone Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <!-- Start a Meeting Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 flex flex-col items-center justify-center">
                        <svg class="w-16 h-16 text-blue-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        <h3 class="text-2xl font-bold mb-4">Start New Meeting</h3>
                        <form action="{{ route('meeting.store') }}" method="POST" class="w-full text-center">
                            @csrf
                            <input type="text" name="title" placeholder="Meeting Topic" class="w-full mb-4 border-gray-300 rounded-md shadow-sm" required>
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition duration-150 ease-in-out">
                                Start Meeting
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Join a Meeting Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 flex flex-col items-center justify-center">
                        <svg class="w-16 h-16 text-green-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                        <h3 class="text-2xl font-bold mb-4">Join Meeting</h3>
                        <form action="{{ route('meeting.join') }}" method="POST" class="w-full text-center">
                            @csrf
                            <input type="text" name="meeting_id" placeholder="Enter Meeting ID (e.g. abc-defg-hij)" class="w-full mb-4 border-gray-300 rounded-md shadow-sm" required>
                            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition duration-150 ease-in-out">
                                Join
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Upcoming/Past Meetings -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-xl font-bold mb-4 border-b pb-2">Your Meetings</h3>
                    @if($meetings->isEmpty())
                        <p class="text-gray-500">You have not hosted any meetings yet.</p>
                    @else
                        <ul class="divide-y divide-gray-200">
                            @foreach($meetings as $meeting)
                                <li class="py-4 flex justify-between items-center">
                                    <div>
                                        <p class="text-lg font-semibold">{{ $meeting->title }}</p>
                                        <p class="text-sm text-gray-500">ID: {{ $meeting->meeting_id }} &bull; {{ $meeting->created_at->format('M d, Y h:i A') }}</p>
                                    </div>
                                    <div>
                                        <a href="{{ route('meeting.show', $meeting->meeting_id) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-1 px-3 rounded">
                                            Re-join
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
