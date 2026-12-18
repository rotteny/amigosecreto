<?php

namespace App\Http\Controllers\Participant;

use App\Actions\EraseParticipant;
use App\Actions\RenameParticipant;
use App\Http\Controllers\Controller;
use App\Http\Props\PersonalDataExport;
use App\Http\Requests\NameRequest;
use App\Models\Participant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Direitos da pessoa sobre os próprios dados: acesso, correção e eliminação. */
class PersonalDataController extends Controller
{
    private const string FILE_NAME = 'meus-dados.json';

    public function show(Participant $me): JsonResponse
    {
        return response()->json(
            PersonalDataExport::of($me),
            headers: ['Content-Disposition' => 'attachment; filename="'.self::FILE_NAME.'"'],
            options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    public function update(NameRequest $request, Participant $me, RenameParticipant $rename): RedirectResponse
    {
        $rename->handle($me, $request->validated('name'));

        return $this->done('Nome atualizado.');
    }

    public function destroy(Request $request, Participant $me, EraseParticipant $erase): RedirectResponse
    {
        $hasLeftGroup = $erase->handle($me);

        $request->session()->invalidate();
        Inertia::clearHistory();

        if (! $hasLeftGroup) {
            return $this->done('Seus dados foram apagados. O nome fica até o fim do grupo, porque alguém tirou você.');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Você saiu do grupo e seus dados foram apagados.']);

        return redirect()->route('home');
    }
}
