@props(['date'])

<time datetime="{{ $date->toIso8601String() }}">{{ $date->avoidMutation()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</time>
