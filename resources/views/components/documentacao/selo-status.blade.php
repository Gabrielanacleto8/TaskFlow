@props(['status'])

<span {{ $attributes->class(['selo', $status->classesVisuais()]) }}>{{ $status->rotulo() }}</span>
