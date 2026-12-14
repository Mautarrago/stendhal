/***************************************************************************
 *                (C) Copyright 2003-2024 - Faiumoni e. V.                 *
 ***************************************************************************
 *                                                                         *
 *   This program is free software; you can redistribute it and/or modify  *
 *   it under the terms of the GNU Affero General Public License as        *
 *   published by the Free Software Foundation; either version 3 of the    *
 *   License, or (at your option) any later version.                       *
 *                                                                         *
 ***************************************************************************/

import { stendhal } from "../../stendhal";

import { DialogContentComponent } from "../toolkit/DialogContentComponent";
import { singletons } from "../../SingletonRepo";

import { Debug } from "../../util/Debug";
import { ScreenCapture } from "../../util/ScreenCapture";
import { HTMLUtil } from "ui/HTMLUtil";


interface MenuAction {
	title: string,
	action: string,
	alt?: string,
	condition?: Function
}

export class ApplicationMenuDialog extends DialogContentComponent {

	private actions = [
			{
				title: "Conta",
				children: [
					{
						title: "Selecionar personagem",
						action: "characterselector"
					},
					{
						title: "Histórico de acesso",
						action: "loginhistory"
					},
					{
						title: "Alterar senha",
						action: "changepassword"
					},
					{
						title: "Sair",
						action: "logout"
					}
				] as MenuAction[]
			},
			{
				title: "Ferramentas",
				children: [
					{
						title: "Capturar tela",
						action: "screenshot",
					},
					/*
					{
						title: "Gravar vídeo",
						alt: "Parar gravação",
						condition: ScreenCapture.isActive,
						action: "screencap"
					},
					*/
					{
						title: "Configurações",
						action: "settings",
					}
				] as MenuAction[]
			},
			{
				title: "Comandos",
				children: [
					{
						title: "Atlas",
						action: "atlas",
					},
					{
						title: "Jogadores online",
						action: "who",
					},
					{
						title: "Hall da fama",
						action: "halloffame",
					},
					{
						title: "Diário de aventuras",
						action: "progressstatus",
					}
				] as MenuAction[]
			},
			{
				title: "Ajuda",
				children: [
					{
						title: "Manual",
						action: "manual",
					},
					{
						title: "Perguntas frequentes",
						action: "faq",
					},
					{
						title: "Guia do iniciante",
						action: "beginnersguide",
					},
					{
						title: "Comandos",
						action: "help",
					},
					{
						title: "Regras",
						action: "rules",
					},
					{
						title: "Sobre",
						action: "about",
					}
				] as MenuAction[]
			},
		]

	constructor() {
		super("applicationmenudialog-template");

		if (Debug.isActive("screencap")) {
			this.actions[1].children.push({
				title: "Gravar vídeo",
				alt: "Parar gravação",
				condition: ScreenCapture.isActive,
				action: "screencap"
			});
		}

		var content = "";
		for (var i = 0; i < this.actions.length; i++) {
			content += "<div class=\"inlineblock buttonColumn\"><h4 class=\"menugroup\">" + HTMLUtil.esc(this.actions[i].title) + "</h4>"
			for (var j = 0; j < this.actions[i].children.length; j++) {
				const action = this.actions[i].children[j];
				let title = action.title;
				if (action.alt && action.condition && action.condition()) {
					title = action.alt;
				}
				content += "<button id=\"menubutton." + action.action + "\" class=\"menubutton\">" + HTMLUtil.esc(title) + "</button><br>";
			}
			content += "</div>";
		}
		this.componentElement.innerHTML = content;

		this.componentElement.addEventListener("click", (event) => {
			this.onClick(event);
		});
	}

	public override getConfigId(): string {
		return "menu";
	}

	private onClick(event: Event) {
		var cmd = (event.target as HTMLInputElement).id?.substring(11);
		if (cmd) {
			singletons.getSlashActionRepo().execute("/" + cmd);
			this.componentElement.dispatchEvent(new Event("close"));
		}
		event.preventDefault();

	}
}
