/***************************************************************************
 *                (C) Copyright 2015-2024 - Faiumoni e. V.                 *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { DialogContentComponent } from "../toolkit/DialogContentComponent";
import { Client } from "../../Client";
import { OutfitPreviewComponent } from "../component/OutfitPreviewComponent";
import { marauroa } from "marauroa";

export class ChooseCharacterDialog extends DialogContentComponent {
	constructor(characters: any) {
		super("choose-character-template");
		const entries = Object.values(characters) as any[];
		const list = this.child("#characters")!;
		const form = this.child("#velkron-create-character") as HTMLFormElement;
		const input = this.child("#velkron-character-name") as HTMLInputElement;
		const status = this.child("#velkron-character-status")!;
		const create = this.child("#velkron-new-character") as HTMLAnchorElement;
		const submit = form.querySelector("button[type=submit]") as HTMLButtonElement;
		this.child("#velkron-character-count")!.textContent = entries.length + " de 2 personagens";
		for (const entry of entries) {
			const attrs = entry.a || {};
			const name = String(attrs.name || "");
			if (!name) continue;
			const button = document.createElement("button");
			button.type = "button";
			button.className = "velkron-character-card";
			const portrait = document.createElement("div");
			portrait.className = "velkron-character-portrait";
			if (typeof attrs.outfit === "string" && attrs.outfit.includes("=")) {
				const preview = new OutfitPreviewComponent();
				portrait.append(preview.componentElement);
				preview.setOutfit(attrs.outfit, attrs.outfit_colors);
			} else {
				portrait.textContent = "⚔";
			}
			const title = document.createElement("strong");
			title.textContent = name;
			const level = document.createElement("span");
			level.textContent = attrs.level != null ? "Nível: " + attrs.level : "Personagem";
			const play = document.createElement("span");
			play.className = "velkron-play-label";
			play.textContent = "Jogar";
			button.append(portrait, title, level, play);
			button.addEventListener("click", () => {
				this.close();
				Client.get().chooseCharacter(name);
			});
			list.append(button);
		}
		if (entries.length >= 2) {
			create.hidden = true;
			form.hidden = true;
			status.textContent = "Você atingiu o limite de dois personagens.";
		} else {
			form.hidden = entries.length > 0;
			create.addEventListener("click", (event) => {
				event.preventDefault();
				form.hidden = false;
				input.focus();
			});
			if (!entries.length) status.textContent = "Você ainda não possui personagens. Crie seu primeiro personagem abaixo.";
			form.addEventListener("submit", (event) => {
				event.preventDefault();
				if (submit.disabled) return;
				const name = input.value.trim().toLowerCase();
				if (!/^[a-z]{4,20}$/.test(name)) {
					status.textContent = "Escolha um nome de 4 a 20 letras, sem números, espaços ou acentos.";
					return;
				}
				if (name === Client.get().username) {
					status.textContent = "Escolha um nick diferente do usuário da conta.";
					return;
				}
				submit.disabled = true;
				status.textContent = "Criando personagem...";
				marauroa.clientFramework.createCharacter(name, {});
			});
		}
		this.child("#logout")!.addEventListener("click", () => window.location.assign("/index.html"));
	}
}
