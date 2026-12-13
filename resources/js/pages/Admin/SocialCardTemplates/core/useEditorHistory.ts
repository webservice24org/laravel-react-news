import { useState } from "react";

type SetStateAction<T> =
    | T
    | ((previous: T) => T);

export default function useEditorHistory<T>(
    initialState: T
) {
    const [present, setPresent] =
        useState<T>(initialState);

    const [past, setPast] =
        useState<T[]>([]);

    const [future, setFuture] =
        useState<T[]>([]);


    /**
     * Set a new state and add the
     * current state to history.
     */
    function set(action: SetStateAction<T>) {
        const next =
            typeof action === "function"
                ? (
                    action as (
                        previous: T
                    ) => T
                )(present)
                : action;

        setPast((previous) => [
            ...previous,
            present,
        ]);

        setPresent(next);

        // Any new change invalidates
        // the redo history.
        setFuture([]);
    }


    /**
     * Undo the most recent change.
     */
    function undo() {
        if (past.length === 0) {
            return;
        }

        const previous =
            past[past.length - 1];

        setPast((previousPast) =>
            previousPast.slice(
                0,
                previousPast.length - 1
            )
        );

        setFuture((previousFuture) => [
            present,
            ...previousFuture,
        ]);

        setPresent(previous);
    }


    /**
     * Redo the most recently undone change.
     */
    function redo() {
        if (future.length === 0) {
            return;
        }

        const next =
            future[0];

        setFuture((previousFuture) =>
            previousFuture.slice(1)
        );

        setPast((previousPast) => [
            ...previousPast,
            present,
        ]);

        setPresent(next);
    }


    return {
        state: present,

        set,

        undo,

        redo,

        canUndo: past.length > 0,

        canRedo: future.length > 0,
    };
}