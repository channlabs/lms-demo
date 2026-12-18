import { useState } from 'react';
import {
    Field,
    FieldContent,
    FieldDescription,
    FieldLabel,
    FieldTitle,
} from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';

type SwitchFieldProps = {
    id: string;
    name: string;
    label: string;
    description?: string;
    defaultChecked?: boolean;
};

/**
 * shadcn switch field. Always submits `1` or `0`, so turning a setting off is persisted too.
 */
export function SwitchField({
    id,
    name,
    label,
    description,
    defaultChecked = false,
}: SwitchFieldProps) {
    const [checked, setChecked] = useState(defaultChecked);

    return (
        <FieldLabel htmlFor={id}>
            <Field orientation="horizontal">
                <FieldContent>
                    <FieldTitle>{label}</FieldTitle>
                    {description && (
                        <FieldDescription>{description}</FieldDescription>
                    )}
                </FieldContent>
                <Switch
                    id={id}
                    checked={checked}
                    onCheckedChange={setChecked}
                />
                <input type="hidden" name={name} value={checked ? '1' : '0'} />
            </Field>
        </FieldLabel>
    );
}
